<?php
/**
 * The work with photocards.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Photocards;

use Pressylo\Modules\Articles\ArticleAccess;
use Pressylo\Modules\Articles\Articles;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Data\PublicFiles;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Draws, keeps and renews cards. A file exists only for a public article.
 */
final class Photocards {

	private const PICTURES = array( 'photo_id', 'second_photo_id', 'portrait_id' );

	/**
	 * What is needed.
	 *
	 * @param PhotocardRepository $cards     The cards.
	 * @param PhotocardTemplates  $templates Their templates.
	 * @param CardContents        $contents  Fills them.
	 * @param CardPainter         $painter   Draws them.
	 * @param PublicFiles         $files     Keeps them.
	 * @param Articles            $articles  Who sees an article.
	 * @param ArticleAccess       $access    What a person sees.
	 */
	public function __construct(
		private readonly PhotocardRepository $cards,
		private readonly PhotocardTemplates $templates,
		private readonly CardContents $contents,
		private readonly CardPainter $painter,
		private readonly PublicFiles $files,
		private readonly Articles $articles,
		private readonly ArticleAccess $access,
	) {
	}

	/**
	 * A card that this person may change.
	 *
	 * @param int   $id    The card.
	 * @param Actor $actor Who wants it.
	 * @return array<string, mixed>
	 * @throws ActionException When there is none.
	 */
	public function find( int $id, Actor $actor ): array {
		$card = $this->cards->find( $id, $this->access->get_visible_scope( $actor ) ) ?? throw ActionException::not_found();
		if ( $card['article_id'] ) {
			$this->articles->find( $card['article_id'], $actor );
		}
		return $card;
	}

	/**
	 * Adds a card and draws it.
	 *
	 * @param int                  $article_id   The article. 0 for a card about several.
	 * @param string               $template_key Its template.
	 * @param CardSize             $size         Its size.
	 * @param array<string, mixed> $fields       What a person has written.
	 * @param int                  $user_id      Who wants it. 0 for the system.
	 * @return array<string, mixed> The card.
	 */
	public function add( int $article_id, string $template_key, CardSize $size, array $fields, int $user_id ): array {
		$fields = self::keep_filled( $fields );
		$id     = $this->cards->insert(
			array(
				'article_id'   => $article_id,
				'template_key' => $template_key,
				'size'         => $size->value,
				'fields'       => $fields,
				'source_hash'  => '',
				'file_name'    => '',
				'status'       => CardStatus::Waiting->value,
				'problem'      => '',
				'is_automatic' => 0 === $user_id,
				'is_edited'    => array() !== $fields,
			),
			$user_id
		);
		return $this->draw( $this->cards->find( $id, AccessScope::everything() ) ?? array() );
	}

	/**
	 * Changes a card and draws it again.
	 *
	 * @param array<string, mixed> $card    The card.
	 * @param array<string, mixed> $changes "template_key" and "fields".
	 * @param int                  $version What the person has seen.
	 * @return array<string, mixed> The card.
	 */
	public function change( array $card, array $changes, int $version ): array {
		if ( isset( $changes['fields'] ) ) {
			$changes['fields'] = self::keep_filled( $changes['fields'] + $card['fields'] );
		}
		$this->cards->update( $card['id'], $changes + array( 'is_edited' => true ), $version );
		return $this->draw( $this->cards->find( $card['id'], AccessScope::everything() ) ?? array() );
	}

	/**
	 * Leaves out what is empty, so the article fills it.
	 *
	 * @param array<string, mixed> $fields What a person has written.
	 * @return array<string, mixed>
	 */
	private static function keep_filled( array $fields ): array {
		$fields = array_map( static fn( mixed $value ): mixed => is_string( $value ) ? sanitize_text_field( $value ) : $value, $fields );
		return array_filter( $fields, static fn( mixed $value ): bool => ! in_array( $value, array( '', 0, array() ), true ) );
	}

	/**
	 * Draws a card as the article is now.
	 *
	 * @param array<string, mixed> $card The card.
	 * @return array<string, mixed> The card.
	 */
	public function draw( array $card ): array {
		$template = $this->templates->get_all()[ $card['template_key'] ] ?? $this->templates->get_all()[ CardDesign::NoPhoto->value ];
		$design   = CardDesign::from( $template['design'] );
		$look     = $this->templates->get_look( $template['settings'] );
		$content  = $this->contents->read( $card['article_id'], $design, $card['fields'] );
		$changes  = array(
			'status'      => CardStatus::Waiting->value,
			'problem'     => '',
			'file_name'   => '',
			'source_hash' => self::describe_source( $design, $look, $content ),
		);
		if ( $content->is_public ) {
			try {
				$file                 = $this->painter->draw( $design, CardSize::from( $card['size'] ), $look, $content );
				$changes['file_name'] = $this->files->write_picture( "card-{$card['id']}-" . strtolower( wp_generate_password( 10, false ) ), $file['type'], $file['bytes'] );
				$changes['status']    = '' === $changes['file_name'] ? CardStatus::Failed->value : CardStatus::Ready->value;
			} catch ( CardException $problem ) {
				$changes['status']  = CardStatus::Failed->value;
				$changes['problem'] = $problem->problem;
			}
		}
		$this->cards->update( $card['id'], $changes, $card['lock_version'] );
		$this->files->remove_picture( $card['file_name'] );
		return $this->cards->find( $card['id'], AccessScope::everything() ) ?? array();
	}

	/**
	 * What a card shows, as one short text.
	 *
	 * @param CardDesign  $design  Its design.
	 * @param CardLook    $look    Its colors.
	 * @param CardContent $content Its content.
	 */
	private static function describe_source( CardDesign $design, CardLook $look, CardContent $content ): string {
		$files = array_map( static fn( ?CardPhoto $photo ): string => $photo ? (string) get_post_meta( $photo->id, '_wp_attached_file', true ) : '', array( $content->photo, $content->second_photo, $content->portrait ) );
		return sha1( (string) wp_json_encode( array( $design->value, $look, $content, $files ) ) );
	}

	/**
	 * An article has changed. Automatic cards are drawn again, those of people are only marked.
	 *
	 * @param int $article_id The article.
	 */
	public function renew( int $article_id ): void {
		foreach ( $this->cards->find_for_article( $article_id ) as $card ) {
			$template = $this->templates->get_all()[ $card['template_key'] ] ?? null;
			if ( ! $template ) {
				continue;
			}
			$design  = CardDesign::from( $template['design'] );
			$content = $this->contents->read( $article_id, $design, $card['fields'] );
			if ( ! $content->is_public ) {
				$this->hide( $card );
			} elseif ( CardStatus::Waiting->value === $card['status'] || ! $card['is_edited'] ) {
				if ( self::describe_source( $design, $this->templates->get_look( $template['settings'] ), $content ) !== $card['source_hash'] || CardStatus::Waiting->value === $card['status'] ) {
					$this->draw( $card );
				}
			} elseif ( self::describe_source( $design, $this->templates->get_look( $template['settings'] ), $content ) !== $card['source_hash'] && CardStatus::Ready->value === $card['status'] ) {
				$this->cards->update( $card['id'], array( 'status' => CardStatus::Outdated->value ), $card['lock_version'] );
			}
		}
	}

	/**
	 * Takes the file of a card away, because the article is not public any more.
	 *
	 * @param array<string, mixed> $card The card.
	 */
	private function hide( array $card ): void {
		if ( '' !== $card['file_name'] ) {
			$this->files->remove_picture( $card['file_name'] );
			$this->cards->update(
				$card['id'],
				array(
					'status'    => CardStatus::Waiting->value,
					'file_name' => '',
				),
				$card['lock_version']
			);
		}
	}

	/**
	 * The article is retracted or gone from the website.
	 *
	 * @param int $article_id The article.
	 */
	public function hide_all( int $article_id ): void {
		array_map( $this->hide( ... ), $this->cards->find_for_article( $article_id ) );
	}

	/**
	 * Removes a card with its file.
	 *
	 * @param array<string, mixed> $card The card.
	 */
	public function remove( array $card ): void {
		$this->files->remove_picture( $card['file_name'] );
		$this->cards->forget( $card['id'] );
	}

	/**
	 * Schema of describe().
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		$text   = array( 'type' => 'string' );
		$number = array( 'type' => 'integer' );
		return array(
			'id'           => $number,
			'version'      => $number,
			'article_id'   => $number,
			'headline'     => $text,
			'article_url'  => $text,
			'template_key' => $text,
			'size'         => InputFields::choice( array_column( CardSize::cases(), 'value' ) ),
			'width'        => $number,
			'height'       => $number,
			'fields'       => InputFields::describe( CardContents::get_fields(), array() ),
			// Addresses of the photos that a person has chosen.
			'pictures'     => InputFields::describe( array_fill_keys( self::PICTURES, $text ) ),
			'status'       => InputFields::choice( array_column( CardStatus::cases(), 'value' ) ),
			'problem'      => $text,
			'is_automatic' => InputFields::flag(),
			'url'          => $text,
			'updated_at'   => $text,
		);
	}

	/**
	 * A card for people and programs.
	 *
	 * @param array<string, mixed> $card The card.
	 * @return array<string, mixed>
	 */
	public function describe( array $card ): array {
		$size = CardSize::from( $card['size'] );
		$post = $card['article_id'] ? get_post( $card['article_id'] ) : null;
		return array(
			'id'           => $card['id'],
			'version'      => $card['lock_version'],
			'article_id'   => $card['article_id'],
			'headline'     => $post instanceof WP_Post ? get_the_title( $post ) : (string) ( $card['fields']['headline'] ?? CardDesign::TopStories->get_label() ),
			'article_url'  => $post instanceof WP_Post && 'publish' === $post->post_status ? (string) get_permalink( $post ) : '',
			'template_key' => $card['template_key'],
			'size'         => $size->value,
			'width'        => $size->get_width(),
			'height'       => $size->get_height(),
			'fields'       => (object) $card['fields'],
			'pictures'     => array_map( static fn( string $field ): string => (string) wp_get_attachment_image_url( $card['fields'][ $field ] ?? 0, 'medium' ), array_combine( self::PICTURES, self::PICTURES ) ),
			'status'       => $card['status'],
			'problem'      => CardException::describe( $card['problem'] ),
			'is_automatic' => $card['is_automatic'],
			'url'          => '' === $card['file_name'] ? '' : $this->files->get_picture_url( $card['file_name'] ),
			'updated_at'   => $card['updated_at'],
		);
	}
}
