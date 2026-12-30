<?php
/**
 * Puts suggestions of AI into an article.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Modules\Articles\AdMode;
use Pressylo\Modules\Articles\ArticleRecords;
use Pressylo\Modules\Articles\ArticleWriter;
use Pressylo\Modules\MediaLibrary\MediaDetailsRepository;
use Pressylo\Modules\MediaLibrary\MediaItems;
use Pressylo\Modules\Taxonomy\Terms;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\RecordChange;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The old values are kept. A value that a person has changed since then is
 * never touched.
 */
final class SuggestionWriter {

	/**
	 * What is needed.
	 *
	 * @param ArticleWriter          $writer  Saves articles.
	 * @param ArticleRecords         $records Rows of articles.
	 * @param AiChangeRepository     $changes What was filled in.
	 * @param MediaItems             $media   Describes pictures.
	 * @param MediaDetailsRepository $details Finds pictures.
	 */
	public function __construct(
		private readonly ArticleWriter $writer,
		private readonly ArticleRecords $records,
		private readonly AiChangeRepository $changes,
		private readonly MediaItems $media,
		private readonly MediaDetailsRepository $details,
	) {
	}

	/**
	 * Schema of suggestions. What is missing stays as it is.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		return array(
			'main_section_id'    => InputFields::id(),
			'topic_ids'          => array( 'type' => 'array' ) + InputFields::ids( 20, 1 ),
			'slug'               => InputFields::text( 120, 1 ),
			'search_title'       => InputFields::text( 110, 1 ),
			'search_description' => InputFields::text( 300, 1 ),
			'front_headline'     => InputFields::text( 100, 1 ),
			'social_headline'    => InputFields::text( 150, 1 ),
			'push_text'          => InputFields::text( 150, 1 ),
			'ad_mode'            => InputFields::choice( array( AdMode::OwnOnly->value ) ),
			'photo_descriptions' => array(
				'type'     => 'array',
				'minItems' => 1,
				'maxItems' => 6,
				'items'    => InputFields::describe(
					array(
						'attachment_id' => InputFields::id(),
						'text'          => InputFields::text( 300, 1 ),
					)
				),
			),
			'key_points'         => array(
				'type'     => 'array',
				'minItems' => 1,
				'maxItems' => 6,
				'items'    => InputFields::text( 250, 1 ),
			),
			'links'              => array(
				'type'     => 'array',
				'minItems' => 1,
				'maxItems' => 5,
				'items'    => InputFields::describe(
					array(
						'article_id' => InputFields::id(),
						'words'      => InputFields::text( 150, 1 ),
					)
				),
			),
		);
	}

	/**
	 * Saves suggestions.
	 *
	 * @param WP_Post              $post         The article.
	 * @param array<string, mixed> $row          Its row.
	 * @param int                  $version      Version that was seen.
	 * @param array<string, mixed> $values       See get_fields().
	 * @param Actor                $actor        Who accepts them, or for whom it is done.
	 * @param AiTask               $task         What they come from.
	 * @param bool                 $is_automatic Whether no person has looked at them.
	 * @return list<RecordChange> For the audit log.
	 */
	public function save( WP_Post $post, array $row, int $version, array $values, Actor $actor, AiTask $task, bool $is_automatic ): array {
		$content = $post->post_content;
		$links   = array();
		foreach ( $values['links'] ?? array() as $link ) {
			$url     = get_permalink( $link['article_id'] );
			$changed = is_string( $url ) && 'publish' === get_post_status( $link['article_id'] ) ? ContentAdditions::add_link( $content, $link['words'], $url ) : $content;
			if ( $changed !== $content ) {
				$content = $changed;
				$links[] = array( 'url' => $url ) + $link;
			}
		}
		if ( $links ) {
			$values['links'] = $links;
		} else {
			unset( $values['links'] );
		}
		if ( ContentAdditions::has_key_points( $content ) ) {
			unset( $values['key_points'] );
		} elseif ( isset( $values['key_points'] ) ) {
			$content = ContentAdditions::write_key_points( $values['key_points'] ) . "\n\n{$content}";
		}
		$logged = array();
		$own    = self::find_pictures( $post );
		$photos = array_values( array_filter( $values['photo_descriptions'] ?? array(), static fn( array $photo ): bool => in_array( $photo['attachment_id'], $own, true ) ) );
		foreach ( $photos as $photo ) {
			$content = ContentAdditions::describe_picture( $content, $photo['attachment_id'], '', $photo['text'] );
			$change  = $this->describe_picture( $photo['attachment_id'], '', $photo['text'] );
			if ( $change ) {
				$logged[] = $change;
			}
		}
		if ( $photos ) {
			$values['photo_descriptions'] = $photos;
		} else {
			unset( $values['photo_descriptions'] );
		}
		if ( ! $values ) {
			return array();
		}
		$old    = array_intersect_key( self::read_values( $post, $row ), $values );
		$fields = self::write_fields( $values, $row ) + ( 'none' === $row['ai_use'] ? array( 'ai_use' => 'assisted' ) : array() );
		if ( $content !== $post->post_content ) {
			$fields['content'] = $content;
		}
		$change = $this->writer->save( $post, $row, $version, $fields, $actor, reason: __( 'Suggestion of AI', 'pressylo' ) );
		$this->changes->insert(
			array(
				'article_id'   => $post->ID,
				'task'         => $task->value,
				'old_values'   => $old,
				'new_values'   => $values,
				'is_automatic' => $is_automatic,
				'undone_at'    => null,
			),
			$actor->user_id
		);
		return array( ...$logged, ...( $change->changes ? array( $change ) : array() ) );
	}

	/**
	 * Brings the old values back.
	 *
	 * @param WP_Post              $post    The article.
	 * @param array<string, mixed> $row     Its row.
	 * @param int                  $version Version that was seen.
	 * @param array<string, mixed> $saved   Row of AiChangeRepository.
	 * @param Actor                $actor   Who wants it.
	 * @return list<RecordChange> For the audit log.
	 */
	public function undo( WP_Post $post, array $row, int $version, array $saved, Actor $actor ): array {
		$now     = self::read_values( $post, $row );
		$new     = $saved['new_values'];
		$back    = array_filter( $saved['old_values'], static fn( mixed $value, string $name ): bool => $now[ $name ] === $new[ $name ], ARRAY_FILTER_USE_BOTH );
		$fields  = self::write_fields( $back, $row );
		$content = $post->post_content;
		foreach ( $new['links'] ?? array() as $link ) {
			$content = ContentAdditions::remove_link( $content, $link['words'], $link['url'] );
		}
		if ( isset( $new['key_points'] ) ) {
			$content = ltrim( str_replace( ContentAdditions::write_key_points( $new['key_points'] ), '', $content ) );
		}
		$logged = array();
		foreach ( $new['photo_descriptions'] ?? array() as $photo ) {
			$content  = ContentAdditions::describe_picture( $content, $photo['attachment_id'], $photo['text'], '' );
			$logged[] = $this->describe_picture( $photo['attachment_id'], $photo['text'], '' );
		}
		if ( $content !== $post->post_content ) {
			$fields['content'] = $content;
		}
		$logged[] = $this->writer->save( $post, $row, $version, $fields, $actor, reason: __( 'Suggestion of AI was undone', 'pressylo' ) );
		$this->changes->update( $saved['id'], array( 'undone_at' => gmdate( 'Y-m-d H:i:s' ) ), $saved['lock_version'] );
		return array_values( array_filter( $logged, static fn( ?RecordChange $change ): bool => $change && array() !== $change->changes ) );
	}

	/**
	 * Values of an article as they are now, with the names of suggestions.
	 *
	 * @param WP_Post              $post The article.
	 * @param array<string, mixed> $row  Its row.
	 * @return array<string, mixed>
	 */
	public static function read_values( WP_Post $post, array $row ): array {
		$search = is_array( $row['search_settings'] ) ? $row['search_settings'] : array();
		$topics = get_the_terms( $post, Terms::TOPIC );
		return array(
			'main_section_id'    => $row['main_section_id'],
			'topic_ids'          => is_array( $topics ) ? array_values( wp_list_pluck( $topics, 'term_id' ) ) : array(),
			'slug'               => urldecode( $post->post_name ),
			'search_title'       => (string) ( $search['title'] ?? '' ),
			'search_description' => (string) ( $search['description'] ?? '' ),
			'front_headline'     => $row['front_headline'],
			'social_headline'    => $row['social_headline'],
			'push_text'          => $row['push_text'],
			'ad_mode'            => $row['ad_mode'],
		);
	}

	/**
	 * The same values as fields of an article.
	 *
	 * @param array<string, mixed> $values See get_fields().
	 * @param array<string, mixed> $row    Its row.
	 * @return array<string, mixed>
	 */
	private static function write_fields( array $values, array $row ): array {
		$search = array_filter(
			array(
				'title'       => $values['search_title'] ?? null,
				'description' => $values['search_description'] ?? null,
			),
			static fn( ?string $value ): bool => null !== $value
		);
		return array_intersect_key( $values, array_flip( array( 'main_section_id', 'topic_ids', 'slug', 'front_headline', 'social_headline', 'push_text', 'ad_mode' ) ) )
			+ ( $search ? array( 'search_settings' => $search + ( is_array( $row['search_settings'] ) ? $row['search_settings'] : array() ) ) : array() );
	}

	/**
	 * Pictures of an article that have no description.
	 *
	 * @param WP_Post $post The article.
	 * @return list<int>
	 */
	public static function find_pictures( WP_Post $post ): array {
		$ids  = ContentAdditions::find_silent_pictures( $post->post_content );
		$main = (int) get_post_thumbnail_id( $post );
		if ( $main && '' === self::read_description( $main ) ) {
			array_unshift( $ids, $main );
		}
		return array_values( array_unique( $ids ) );
	}

	/**
	 * What the media library says about a picture.
	 *
	 * @param int $image_id The picture.
	 */
	private static function read_description( int $image_id ): string {
		return trim( (string) get_post_meta( $image_id, '_wp_attachment_image_alt', true ) );
	}

	/**
	 * Changes the description of a picture in the media library.
	 *
	 * @param int    $image_id The picture.
	 * @param string $old      Its description now. Another one stays as it is.
	 * @param string $words    What can be seen.
	 */
	private function describe_picture( int $image_id, string $old, string $words ): ?RecordChange {
		$before = self::read_description( $image_id ) === $old ? $this->details->find_by_attachments( array( $image_id ), AccessScope::everything() )[ $image_id ] ?? null : null;
		return $before ? $this->media->save( $before, array( 'alt_text' => $words ) ) : null;
	}
}
