<?php
/**
 * Saves articles.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

use Pressylo\Modules\Authors\ArticleBylineRepository;
use Pressylo\Modules\Authors\AuthorProfileRepository;
use Pressylo\Modules\Authors\AuthorProfiles;
use Pressylo\Modules\Taxonomy\DeskRepository;
use Pressylo\Modules\Taxonomy\Terms;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Audit\RecordChange;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Events\Events;
use WP_Post;
use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Always through WordPress, so other plugins, versions and caches work as
 * usual. ArticleSync then brings our tables up to date.
 */
final class ArticleWriter {

	/**
	 * What is needed.
	 *
	 * @param ArticleDetailsRepository $details  Rows of articles.
	 * @param ArticleRecords           $records  Rows that were read.
	 * @param ArticleAccess            $access   Who may do what.
	 * @param ArticleBylineRepository  $bylines  Names of authors.
	 * @param AuthorProfiles           $authors  Finds the profile of the writer.
	 * @param AuthorProfileRepository  $profiles All authors.
	 * @param DeskRepository           $desks    All desks.
	 * @param Database                 $database For the caches of WordPress.
	 */
	public function __construct(
		private readonly ArticleDetailsRepository $details,
		private readonly ArticleRecords $records,
		private readonly ArticleAccess $access,
		private readonly ArticleBylineRepository $bylines,
		private readonly AuthorProfiles $authors,
		private readonly AuthorProfileRepository $profiles,
		private readonly DeskRepository $desks,
		private readonly Database $database,
	) {
	}

	/**
	 * Makes an empty article for the person.
	 *
	 * @param Actor  $actor    Who writes it.
	 * @param string $headline Its headline.
	 * @throws ActionException When WordPress refuses it.
	 */
	public function create( Actor $actor, string $headline ): WP_Post {
		// Every article begins without a word, which WordPress does not like.
		add_filter( 'wp_insert_post_empty_content', '__return_false', PHP_INT_MAX );
		$id = self::without_version(
			static fn(): mixed => wp_insert_post(
				wp_slash(
					array(
						'post_type'   => 'post',
						'post_status' => 'draft',
						'post_title'  => sanitize_text_field( $headline ),
						'post_author' => $actor->user_id,
					)
				),
				true
			)
		);
		remove_filter( 'wp_insert_post_empty_content', '__return_false', PHP_INT_MAX );
		if ( is_wp_error( $id ) ) {
			throw new ActionException( 'not_saved', esc_html( $id->get_error_message() ), 409 );
		}
		$profile_id = $actor->user_id ? $this->authors->get_id_for_user( $actor->user_id ) : 0;
		if ( $profile_id ) {
			$this->bylines->save(
				$id,
				array(
					array(
						'author_profile_id' => $profile_id,
						'credit_role'       => 'reporter',
					),
				)
			);
		}
		return get_post( $id ) ?? throw ActionException::not_found();
	}

	/**
	 * Changes an article.
	 *
	 * @param WP_Post              $post         As it is.
	 * @param array<string, mixed> $row          Its row.
	 * @param int                  $version      Version that the person has seen.
	 * @param array<string, mixed> $input        Fields of ArticleFields.
	 * @param Actor                $actor        Who does it.
	 * @param bool                 $keeps_version Whether WordPress keeps the text as a version.
	 * @param array<string, mixed> $state        Further columns, e.g. after publishing.
	 * @param array<string, mixed> $core         Further fields of WordPress, e.g. the status.
	 * @param string               $reason       Why, for the audit log.
	 * @throws ActionException When something is wrong.
	 */
	public function save( WP_Post $post, array $row, int $version, array $input, Actor $actor, bool $keeps_version = true, array $state = array(), array $core = array(), string $reason = '' ): RecordChange {
		$id      = $post->ID;
		$old     = $this->describe_for_log( $post, $row );
		$before  = $row;
		$changes = $state + $this->read_details( $input, $row, $actor );
		$core   += $this->read_core( $input );
		$stage   = isset( $state['stage'] ) ? ArticleStage::from( $row['stage'] ) : self::find_stage( $post, $row, $changes, $core, $input, $actor );
		$is_lost = $stage->value !== $row['stage'] && ! isset( $state['stage'] );
		if ( $is_lost ) {
			$changes['stage'] = $stage->value;
			$core            += array( 'post_status' => $stage->get_post_status() );
		}
		if ( 'future' === $post->post_status && in_array( $core['post_status'] ?? '', array( 'draft', 'pending' ), true ) ) {
			$core += self::get_empty_date();
		}
		$this->details->update( $id, $changes, $version );
		$this->records->forget( $id );
		if ( isset( $input['bylines'] ) ) {
			$core += $this->save_bylines( $post, $input['bylines'], $actor );
		}
		if ( isset( $input['topic_ids'] ) ) {
			$this->check_terms( $input['topic_ids'], Terms::TOPIC, 'topic_ids' );
			wp_set_object_terms( $id, $input['topic_ids'], Terms::TOPIC );
		}
		if ( isset( $input['main_image_id'] ) ) {
			$this->save_image( $id, $input['main_image_id'] );
		}
		$write  = static fn(): mixed => wp_update_post( wp_slash( array( 'ID' => $id ) + $core ), true );
		$write  = isset( $core['post_content'] ) ? $write : static fn(): mixed => self::with_old_text( $write );
		$result = $keeps_version ? $write() : self::without_version( $write );
		if ( is_wp_error( $result ) ) {
			throw new ActionException( 'not_saved', esc_html( $result->get_error_message() ), 409 );
		}
		$this->records->forget( $id );
		$this->database->after_rollback(
			function () use ( $id ): void {
				clean_post_cache( $id );
				$this->records->forget( $id );
			}
		);
		$post = get_post( $id ) ?? throw ActionException::not_found();
		$row  = $this->records->get( $post );
		if ( $input && ! $this->access->can_change( $actor, $row, $input ) ) {
			throw ActionException::invalid_input( array( 'main_section_id' => esc_html__( 'You may not move an article there.', 'pressylo' ) ) );
		}
		if ( $is_lost ) {
			/**
			 * Runs when a change has ended approvals.
			 *
			 * @since 1.0.0
			 *
			 * @param int                  $id    The article.
			 * @param array<string, mixed> $row   It before the change.
			 * @param ArticleStage         $stage Its new stage.
			 * @param Actor                $actor Who has changed it.
			 */
			do_action( 'pressylo_article_lost_approval', $id, $before, $stage, $actor );
		}
		// Marked only now. When it is published as breaking news, ArticleSync tells it.
		if ( 'publish' === $before['post_status'] && 'publish' === $post->post_status && ! $before['is_breaking'] && $row['is_breaking'] ) {
			$payload = array(
				'article_id' => $id,
				'section_id' => $row['main_section_id'],
			);
			$this->database->after_commit( static fn() => Events::send( 'breaking_news_published', $payload, $actor ) );
		}
		$versions = $keeps_version ? wp_get_latest_revision_id_and_total_count( $id ) : array();
		return RecordChange::create( 'post', $id, $post->post_title, $old, $this->describe_for_log( $post, $row ), $reason, is_array( $versions ) ? (int) ( $versions['latest_id'] ?? 0 ) : 0 );
	}

	/**
	 * Its stage after this change.
	 *
	 * @param WP_Post              $post    As it is.
	 * @param array<string, mixed> $row     Its row.
	 * @param array<string, mixed> $changes New columns.
	 * @param array<string, mixed> $core    New fields of WordPress.
	 * @param array<string, mixed> $input   What was sent.
	 * @param Actor                $actor   Who does it.
	 */
	private static function find_stage( WP_Post $post, array $row, array $changes, array $core, array $input, Actor $actor ): ArticleStage {
		$section_id = $changes['main_section_id'] ?? $row['main_section_id'];
		$sections   = $core['post_category'] ?? array();
		if ( $sections && ! in_array( $section_id, $sections, true ) ) {
			$section_id = $sections[0];
		}
		$is_changed = isset( $input['main_image_id'] ) && (int) get_post_thumbnail_id( $post ) !== $input['main_image_id'];
		foreach ( array( 'post_title', 'post_excerpt', 'post_content' ) as $field ) {
			$is_changed = $is_changed || ( isset( $core[ $field ] ) && $core[ $field ] !== $post->$field );
		}
		return PublishingRules::find_stage( $row, (int) $section_id, $is_changed, $actor );
	}

	/**
	 * Runs something while WordPress leaves the old text as it is. It was
	 * checked when it was written. Otherwise a person who changes only the
	 * headline would remove what only some people may write, e.g. a map.
	 *
	 * @param callable(): mixed $work What to do.
	 */
	private static function with_old_text( callable $work ): mixed {
		$place = has_filter( 'content_save_pre', 'wp_filter_post_kses' );
		if ( ! is_int( $place ) ) {
			return $work();
		}
		remove_filter( 'content_save_pre', 'wp_filter_post_kses', $place );
		try {
			return $work();
		} finally {
			add_filter( 'content_save_pre', 'wp_filter_post_kses', $place );
		}
	}

	/**
	 * Runs something while WordPress keeps no version.
	 *
	 * @param callable(): mixed $work What to do.
	 */
	private static function without_version( callable $work ): mixed {
		add_filter( 'wp_revisions_to_keep', '__return_zero', PHP_INT_MAX );
		try {
			return $work();
		} finally {
			remove_filter( 'wp_revisions_to_keep', '__return_zero', PHP_INT_MAX );
		}
	}

	/**
	 * Fields that WordPress has itself.
	 *
	 * @param array<string, mixed> $input What was sent.
	 * @return array<string, mixed>
	 */
	private function read_core( array $input ): array {
		$core = array();
		if ( isset( $input['headline'] ) ) {
			$core['post_title'] = sanitize_text_field( $input['headline'] );
		}
		if ( isset( $input['standfirst'] ) ) {
			$core['post_excerpt'] = sanitize_textarea_field( $input['standfirst'] );
		}
		// WordPress itself removes code from it that the person may not write.
		if ( isset( $input['content'] ) ) {
			$core['post_content'] = $input['content'];
		}
		if ( isset( $input['slug'] ) ) {
			$core['post_name'] = sanitize_title( $input['slug'] );
		}
		if ( isset( $input['has_comments'] ) ) {
			$core['comment_status'] = $input['has_comments'] ? 'open' : 'closed';
		}
		if ( isset( $input['section_ids'] ) ) {
			$this->check_terms( $input['section_ids'], Terms::SECTION, 'section_ids' );
			$core['post_category'] = $input['section_ids'];
		}
		return $core;
	}

	/**
	 * Fields of our own row.
	 *
	 * @param array<string, mixed> $input What was sent.
	 * @param array<string, mixed> $row   As it is.
	 * @param Actor                $actor Who does it.
	 * @return array<string, mixed>
	 * @throws ActionException When something is wrong.
	 */
	private function read_details( array &$input, array $row, Actor $actor ): array {
		$details = array_intersect_key( $input, array_flip( ArticleFields::DETAILS ) );
		$errors  = array();
		foreach ( $details as $name => $value ) {
			if ( in_array( $name, ArticleFields::MOMENTS, true ) ) {
				$details[ $name ] = null === $value ? null : gmdate( 'Y-m-d H:i:s', (int) strtotime( (string) $value ) );
			} elseif ( is_string( $value ) ) {
				$details[ $name ] = sanitize_text_field( $value );
			} elseif ( is_array( $value ) ) {
				$details[ $name ] = map_deep( $value, static fn( mixed $item ): mixed => is_string( $item ) ? sanitize_text_field( $item ) : $item );
			}
		}
		foreach ( array( array( 'lead_media', 'url' ), array( 'search_settings', 'original_url' ) ) as list( $name, $field ) ) {
			if ( ! empty( $input[ $name ][ $field ] ) ) {
				$details[ $name ][ $field ] = sanitize_url( $input[ $name ][ $field ], array( 'http', 'https' ) );
				if ( '' === $details[ $name ][ $field ] ) {
					$errors[ "{$name}.{$field}" ] = esc_html__( 'This is not a web address.', 'pressylo' );
				}
			}
		}
		if ( ! empty( $details['desk_id'] ) && ! $this->desks->find( $details['desk_id'], AccessScope::everything() ) ) {
			$errors['desk_id'] = esc_html__( 'This desk does not exist any more.', 'pressylo' );
		}
		if ( isset( $details['expires_at'] ) && $details['expires_at'] !== $row['expires_at'] && $details['expires_at'] <= gmdate( 'Y-m-d H:i:s' ) ) {
			$errors['expires_at'] = esc_html__( 'This moment is over.', 'pressylo' );
		}
		if ( array_key_exists( 'embargo_until', $details ) && $details['embargo_until'] !== $row['embargo_until'] ) {
			$this->check_embargo( $details['embargo_until'], $row, $actor );
		}
		if ( ! empty( $details['is_breaking'] ) && ! $row['is_breaking'] && ! $this->access->can( $actor, 'publish_breaking_news', $row ) ) {
			$errors['is_breaking'] = esc_html__( 'You may not mark breaking news.', 'pressylo' );
		}
		if ( isset( $input['main_section_id'] ) ) {
			$details['main_section_id'] = $input['main_section_id'];
			// WordPress put it into the default section only because there was no other.
			$sections = wp_get_post_categories( $row['id'] );
			$sections = $input['section_ids'] ?? array_values( array_diff( is_array( $sections ) ? $sections : array(), array( (int) get_option( 'default_category' ) ) ) );
			// The main section is always one of the sections.
			if ( $input['main_section_id'] && ! in_array( $input['main_section_id'], $sections, true ) ) {
				// A new one takes the place of the old one.
				$sections             = isset( $input['section_ids'] ) ? $sections : array_values( array_diff( $sections, array( $row['main_section_id'] ) ) );
				$input['section_ids'] = array( $input['main_section_id'], ...$sections );
			}
		}
		if ( $errors ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Escaped above, one by one.
			throw ActionException::invalid_input( $errors );
		}
		return $details;
	}

	/**
	 * Whether somebody may set or lift this embargo.
	 *
	 * @param string|null          $until New end.
	 * @param array<string, mixed> $row   The article.
	 * @param Actor                $actor Who does it.
	 * @throws ActionException When not.
	 */
	private function check_embargo( ?string $until, array $row, Actor $actor ): void {
		if ( ! $this->access->can( $actor, 'set_embargo', $row ) ) {
			throw ActionException::invalid_input( array( 'embargo_until' => esc_html__( 'You may not change the embargo.', 'pressylo' ) ) );
		}
		$is_public    = in_array( $row['post_status'], array( 'publish', 'private' ), true );
		$is_too_early = 'future' === $row['post_status'] && null !== $until && $until > $row['published_at'];
		if ( null !== $until && ( $is_public || $is_too_early ) ) {
			throw ActionException::invalid_input( array( 'embargo_until' => $is_public ? esc_html__( 'This article is already published.', 'pressylo' ) : esc_html__( 'The article is scheduled before this moment.', 'pressylo' ) ) );
		}
	}

	/**
	 * Refuses sections and topics that do not exist.
	 *
	 * @param list<int> $ids      Terms.
	 * @param string    $taxonomy Which kind.
	 * @param string    $field    Name of the field.
	 * @throws ActionException When one is missing.
	 */
	private function check_terms( array $ids, string $taxonomy, string $field ): void {
		_prime_term_caches( $ids );
		foreach ( $ids as $id ) {
			if ( ! get_term( $id, $taxonomy ) instanceof WP_Term ) {
				throw ActionException::invalid_input( array( $field => esc_html__( 'One of these does not exist any more.', 'pressylo' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Name of a field.
			}
		}
	}

	/**
	 * What was planned and taken back has no day any more. Else it would be
	 * published with the old one later.
	 *
	 * @return array<string, mixed> Fields of WordPress.
	 */
	public static function get_empty_date(): array {
		return array(
			'edit_date'     => true,
			'post_date'     => current_time( 'mysql' ),
			'post_date_gmt' => '0000-00-00 00:00:00',
		);
	}

	/**
	 * Saves the names.
	 *
	 * @param WP_Post                                                  $post    The article.
	 * @param list<array{author_profile_id: int, credit_role: string}> $bylines Authors in their order.
	 * @param Actor                                                    $actor   Who does it.
	 * @return array<string, int> The first one with an account is the author in WordPress. People who name a colleague first keep their own article.
	 * @throws ActionException When one is missing.
	 */
	private function save_bylines( WP_Post $post, array $bylines, Actor $actor ): array {
		$ids      = array_column( $bylines, 'author_profile_id' );
		$profiles = $this->profiles->find_many( $ids, AccessScope::everything() );
		if ( array_diff( $ids, array_keys( $profiles ) ) ) {
			throw ActionException::invalid_input( array( 'bylines' => esc_html__( 'One of these does not exist any more.', 'pressylo' ) ) );
		}
		$seen = array();
		foreach ( $bylines as $position => $byline ) {
			$key = "{$byline['author_profile_id']}:{$byline['credit_role']}";
			if ( isset( $seen[ $key ] ) ) {
				unset( $bylines[ $position ] );
			}
			$seen[ $key ] = true;
		}
		$this->bylines->save( $post->ID, array_values( $bylines ) );
		if ( $actor->user_id > 0 && (int) $post->post_author === $actor->user_id && in_array( $actor->user_id, array_column( $profiles, 'user_id' ), true ) ) {
			return array();
		}
		foreach ( $ids as $profile_id ) {
			if ( $profiles[ $profile_id ]['user_id'] ) {
				return array( 'post_author' => $profiles[ $profile_id ]['user_id'] );
			}
		}
		return array();
	}

	/**
	 * Saves the main picture.
	 *
	 * @param int $id       The article.
	 * @param int $image_id The picture. 0 for none.
	 * @throws ActionException When it is no picture.
	 */
	private function save_image( int $id, int $image_id ): void {
		if ( 0 === $image_id ) {
			delete_post_thumbnail( $id );
			return;
		}
		if ( ! wp_attachment_is_image( $image_id ) ) {
			throw ActionException::invalid_input( array( 'main_image_id' => esc_html__( 'This is not a picture.', 'pressylo' ) ) );
		}
		set_post_thumbnail( $id, $image_id );
	}

	/**
	 * What the audit log compares.
	 *
	 * @param WP_Post              $post The post.
	 * @param array<string, mixed> $row  Its row.
	 * @return array<string, mixed>
	 */
	private function describe_for_log( WP_Post $post, array $row ): array {
		$names = static function ( string $taxonomy ) use ( $post ): string {
			$terms = get_the_terms( $post->ID, $taxonomy );
			return is_array( $terms ) ? implode( ', ', array_map( Terms::get_name( ... ), $terms ) ) : '';
		};
		return array(
			'headline'      => $post->post_title,
			'content'       => $post->post_content,
			'standfirst'    => $post->post_excerpt,
			'slug'          => $post->post_name,
			'status'        => $post->post_status,
			'stage'         => $row['stage'],
			'published_at'  => $row['published_at'],
			'sections'      => $names( Terms::SECTION ),
			'topics'        => $names( Terms::TOPIC ),
			'authors'       => implode( ', ', array_column( $this->bylines->get_for( array( $post->ID ) )[ $post->ID ] ?? array(), 'display_name' ) ),
			'main_image_id' => (int) get_post_thumbnail_id( $post ),
			'has_comments'  => 'open' === $post->comment_status,
		) + array_intersect_key( $row, array_flip( ArticleFields::DETAILS ) );
	}
}
