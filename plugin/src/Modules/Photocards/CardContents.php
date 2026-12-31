<?php
/**
 * Fills photocards from articles.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Photocards;

use Pressylo\Modules\Articles\ArticleRecords;
use Pressylo\Modules\Articles\ArticleVisibility;
use Pressylo\Modules\Articles\PublicArticles;
use Pressylo\Modules\Articles\StoryFormat;
use Pressylo\Modules\Authors\PublicAuthors;
use Pressylo\Modules\MediaLibrary\MediaDetailsRepository;
use Pressylo\Modules\MediaLibrary\MediaLicence;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Brand\DateLine;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What a person has written on a card comes first, then what the article says.
 */
final class CardContents {

	private const MOST_HEADLINES = 5;

	/**
	 * Schema of what a person can write on a card. Everything is optional.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		return array(
			'headline'        => InputFields::text( 300 ),
			'marked_words'    => InputFields::text( 200 ),
			'label'           => InputFields::text( 60 ),
			'photo_id'        => array( 'default' => 0 ) + InputFields::id( 0 ),
			'second_photo_id' => array( 'default' => 0 ) + InputFields::id( 0 ),
			'portrait_id'     => array( 'default' => 0 ) + InputFields::id( 0 ),
			'person_name'     => InputFields::text( 120 ),
			'person_role'     => InputFields::text( 120 ),
			'number'          => InputFields::text( 40 ),
			'text'            => InputFields::text( 300 ),
			'sponsor'         => InputFields::text( 120 ),
			'article_ids'     => InputFields::ids( self::MOST_HEADLINES ),
		);
	}

	/**
	 * What is needed.
	 *
	 * @param ArticleRecords         $records  Fields of articles.
	 * @param PublicArticles         $articles What readers may see.
	 * @param PublicAuthors          $authors  Who wrote it.
	 * @param MediaDetailsRepository $media    Rights and focal points.
	 */
	public function __construct(
		private readonly ArticleRecords $records,
		private readonly PublicArticles $articles,
		private readonly PublicAuthors $authors,
		private readonly MediaDetailsRepository $media,
	) {
	}

	/**
	 * Designs that suit an article, the best first.
	 *
	 * @param int $article_id The article.
	 * @return list<CardDesign>
	 */
	public function suggest_designs( int $article_id ): array {
		$post = get_post( $article_id );
		if ( ! $post instanceof WP_Post ) {
			return array( CardDesign::NoPhoto );
		}
		$row     = $this->records->get( $post );
		$photo   = $this->find_photo( (int) get_post_thumbnail_id( $post ) );
		$designs = match ( true ) {
			$row['is_breaking'] => array( CardDesign::Breaking ),
			StoryFormat::LiveBlog->value === $row['story_format'] => array( CardDesign::Live ),
			in_array( $row['story_format'], array( StoryFormat::Opinion->value, StoryFormat::Editorial->value ), true ) => array( CardDesign::Opinion ),
			StoryFormat::Interview->value === $row['story_format'] && '' !== self::find_quote( $post )['text'] => array( CardDesign::Quote ),
			default => array(),
		};
		$designs = array_values( array_filter( $designs, static fn( CardDesign $design ): bool => $photo || ! $design->needs_photo() || CardDesign::Breaking === $design ) );
		return array( ...$designs, ...( $photo ? array( CardDesign::Standard ) : array() ), CardDesign::NoPhoto );
	}

	/**
	 * Content of a card.
	 *
	 * @param int                  $article_id The article, or 0.
	 * @param CardDesign           $design     The design.
	 * @param array<string, mixed> $fields     What a person has written.
	 */
	public function read( int $article_id, CardDesign $design, array $fields ): CardContent {
		$fields += array_map( static fn( array $field ): mixed => $field['default'] ?? array(), self::get_fields() );
		$post    = $article_id ? get_post( $article_id ) : null;
		$row     = $post instanceof WP_Post ? $this->records->get( $post ) : null;
		$quote   = CardDesign::Quote === $design && $post instanceof WP_Post ? self::find_quote( $post ) : array();
		$author  = CardDesign::Opinion === $design && $post instanceof WP_Post ? $this->find_author( $article_id ) : array();
		$date    = $post instanceof WP_Post && 'publish' === $post->post_status ? (int) get_post_time( 'U', true, $post ) : time();
		return new CardContent(
			self::choose( $fields['headline'], CardDesign::Quote === $design ? (string) ( $quote['text'] ?? '' ) : '', (string) ( $row['social_headline'] ?? '' ), $post instanceof WP_Post ? $post->post_title : '', CardDesign::TopStories === $design ? _x( 'Top stories', 'on a photocard', 'pressylo' ) : '' ),
			array_values( array_filter( (array) preg_split( '/[\s,]+/u', $fields['marked_words'] ), static fn( mixed $word ): bool => is_string( $word ) && '' !== $word ) ),
			self::choose( $fields['label'], $row ? PublicArticles::describe_section( $row['main_section_id'] )['name'] : '' ),
			$this->find_photo( $fields['photo_id'] ? $fields['photo_id'] : ( $post instanceof WP_Post ? (int) get_post_thumbnail_id( $post ) : 0 ) ),
			$this->find_photo( $fields['second_photo_id'] ),
			$this->find_photo( $fields['portrait_id'] ? $fields['portrait_id'] : (int) ( $quote['image_id'] ?? $author['photo_id'] ?? 0 ) ),
			self::choose( $fields['person_name'], (string) ( $quote['name'] ?? $author['name'] ?? '' ) ),
			self::choose( $fields['person_role'], (string) ( $quote['role'] ?? $author['job_title'] ?? '' ) ),
			trim( $fields['number'] ),
			trim( $fields['text'] ),
			DateLine::write_digits( (string) wp_date( (string) get_option( 'date_format' ), $date ) ),
			$this->name_sponsor( $fields['sponsor'], $article_id, $row ),
			array_map( static fn( int $id ): string => self::clean( (string) get_post_field( 'post_title', $id ) ), $this->articles->keep_listed( array_values( $fields['article_ids'] ) ) ),
			0 === $article_id || ( $post instanceof WP_Post && $row && ArticleVisibility::is_public( $post, $row ) ),
			is_rtl()
		);
	}

	/**
	 * The first text that is not empty.
	 *
	 * @param string ...$texts Texts, the most wanted first.
	 */
	private static function choose( string ...$texts ): string {
		foreach ( $texts as $text ) {
			$text = self::clean( $text );
			if ( '' !== $text ) {
				return $text;
			}
		}
		return '';
	}

	/**
	 * Text without markup.
	 *
	 * @param string $text As it was saved.
	 */
	private static function clean( string $text ): string {
		return trim( (string) preg_replace( '/\s+/u', ' ', wp_specialchars_decode( wp_strip_all_tags( html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ), ENT_QUOTES ) ) );
	}

	/**
	 * Who pays. A paid article always says so.
	 *
	 * @param string                    $own        What a person has written.
	 * @param int                       $article_id The article.
	 * @param array<string, mixed>|null $row        Its fields.
	 */
	private function name_sponsor( string $own, int $article_id, ?array $row ): string {
		$name = self::clean( $own );
		if ( '' === $name && ! ( $row['is_sponsored'] ?? false ) ) {
			return '';
		}
		$name = '' === $name ? (string) ( $this->articles->describe( $article_id )['sponsor']['name'] ?? '' ) : $name;
		/* translators: %s: name of a company. */
		return '' === $name ? StoryFormat::Sponsored->get_label() : sprintf( _x( 'Sponsored by %s', 'on a photocard', 'pressylo' ), $name );
	}

	/**
	 * A photo that may be used. None when nobody knows its licence, or when it has ended.
	 *
	 * @param int $id Its id.
	 */
	private function find_photo( int $id ): ?CardPhoto {
		if ( ! $id || ! wp_attachment_is_image( $id ) ) {
			return null;
		}
		$row = $this->media->find_by_attachments( array( $id ), AccessScope::everything() )[ $id ] ?? array();
		if ( MediaLicence::Unknown->value === ( $row['licence'] ?? '' ) || ( isset( $row['licence_ends_on'] ) && $row['licence_ends_on'] < wp_date( 'Y-m-d' ) ) ) {
			return null;
		}
		return new CardPhoto( $id, (int) ( $row['focal_x'] ?? 50 ), (int) ( $row['focal_y'] ?? 50 ), self::clean( (string) ( $row['credit'] ?? '' ) ), MediaLicence::tryFrom( (string) ( $row['licence'] ?? '' ) )?->needs_credit() ?? false );
	}

	/**
	 * The first author of an article.
	 *
	 * @param int $article_id The article.
	 * @return array<string, mixed>
	 */
	private function find_author( int $article_id ): array {
		$byline = $this->authors->read_bylines( array( $article_id ) )[ $article_id ][0] ?? null;
		$author = $byline && $byline['author_profile_id'] ? $this->authors->find( $byline['author_profile_id'] ) : null;
		return $author ?? array( 'name' => (string) ( $byline['display_name'] ?? '' ) );
	}

	/**
	 * The first quote with a speaker in the text.
	 *
	 * @param WP_Post $post The article.
	 * @return array{text: string, name: string, role: string, image_id: int}
	 */
	private static function find_quote( WP_Post $post ): array {
		$found = array(
			'text'     => '',
			'name'     => '',
			'role'     => '',
			'image_id' => 0,
		);
		if ( ! has_block( 'pressylo/speaker-quote', $post ) ) {
			return $found;
		}
		foreach ( parse_blocks( $post->post_content ) as $block ) {
			if ( 'pressylo/speaker-quote' !== $block['blockName'] ) {
				continue;
			}
			foreach ( $block['innerBlocks'] as $part ) {
				if ( 'core/image' === $part['blockName'] ) {
					$found['image_id'] = (int) ( $part['attrs']['id'] ?? 0 );
				} elseif ( 'core/quote' === $part['blockName'] ) {
					$html          = render_block( $part );
					$cite          = 1 === preg_match( '#<cite>(.*?)</cite>#s', $html, $match ) ? self::clean( $match[1] ) : '';
					$names         = array_map( trim( ... ), explode( ',', $cite, 2 ) );
					$found['text'] = (string) preg_replace( '/^[“”"„«»\s]+|[“”"„«»\s]+$/u', '', self::clean( (string) preg_replace( '#<cite>.*?</cite>#s', '', $html ) ) );
					$found['name'] = $names[0];
					$found['role'] = $names[1] ?? '';
				}
			}
			break;
		}
		return $found;
	}
}
