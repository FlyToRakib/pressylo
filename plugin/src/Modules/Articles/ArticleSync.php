<?php
/**
 * Keeps our tables equal to WordPress.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

use Pressylo\Modules\Authors\ArticleBylineRepository;
use Pressylo\Modules\Authors\AuthorProfiles;
use Pressylo\Modules\Authors\CreditRole;
use Pressylo\Modules\MediaLibrary\MediaUseRepository;
use Pressylo\Modules\Taxonomy\Terms;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Actions\ActionRunner;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Events\Events;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Articles change through the Newsroom, wp-admin, other plugins and imports. It
 * listens to WordPress, so none of these ways is forgotten.
 */
final class ArticleSync {

	/**
	 * What is needed.
	 *
	 * @param ArticleDetailsRepository $details    Rows of articles.
	 * @param ArticleRecords           $records    Rows that were read.
	 * @param ArticleTermRepository    $terms      Lists of readers.
	 * @param ArticleSearchRepository  $search     Words for the search.
	 * @param ArticleBylineRepository  $bylines    Names of authors.
	 * @param MediaUseRepository       $media_uses Which article shows which file.
	 * @param AuthorProfiles           $authors    Profiles of accounts.
	 * @param ActionRunner             $runner     Tells whether the Newsroom does it.
	 * @param Database                 $database   Events wait until everything is saved.
	 */
	public function __construct(
		private readonly ArticleDetailsRepository $details,
		private readonly ArticleRecords $records,
		private readonly ArticleTermRepository $terms,
		private readonly ArticleSearchRepository $search,
		private readonly ArticleBylineRepository $bylines,
		private readonly MediaUseRepository $media_uses,
		private readonly AuthorProfiles $authors,
		private readonly ActionRunner $runner,
		private readonly Database $database,
	) {
	}

	/**
	 * A post was saved, with its sections and topics.
	 *
	 * @param int          $id     The post.
	 * @param WP_Post      $post   As it is now.
	 * @param WP_Post|null $before As it was.
	 */
	public function on_saved( int $id, WP_Post $post, ?WP_Post $before ): void {
		if ( 'post' !== $post->post_type || 'auto-draft' === $post->post_status ) {
			return;
		}
		$is_outside = ! $this->runner->is_running();
		$is_changed = $before && ( $before->post_title !== $post->post_title || $before->post_excerpt !== $post->post_excerpt || $before->post_content !== $post->post_content );
		$this->sync( $post, $is_outside, true, $is_changed );
		$was_public = $before && 'publish' === $before->post_status;
		$is_public  = 'publish' === $post->post_status;
		$event      = match ( true ) {
			$is_public && ! $was_public => 'article_published',
			$was_public && ! $is_public => 'article_unpublished',
			$is_public                  => 'article_updated',
			default                     => '',
		};
		$is_breaking = 'article_published' === $event && ( $this->details->find( $id, AccessScope::everything() )['is_breaking'] ?? false );
		if ( '' !== $event ) {
			$actor = $is_outside && 0 === get_current_user_id() ? Actor::for_system() : Actor::from_request( Surface::WordPressAdmin );
			$this->database->after_commit(
				static function () use ( $id, $event, $actor, $is_breaking ): void {
					$payload = array(
						'article_id' => $id,
						'section_id' => self::read_section( $id ),
					);
					Events::send( $event, $payload, $actor );
					if ( $is_breaking ) {
						Events::send( 'breaking_news_published', $payload, $actor );
					}
				}
			);
		}
	}

	/**
	 * First section of a post. 0 for none.
	 *
	 * @param int $id The post.
	 */
	private static function read_section( int $id ): int {
		$sections = wp_get_post_categories( $id );
		return is_array( $sections ) ? (int) ( $sections[0] ?? 0 ) : 0;
	}

	/**
	 * Sections or topics were changed without saving the post.
	 *
	 * @param int $id The post.
	 */
	public function on_terms_changed( int $id ): void {
		$post = get_post( $id );
		if ( $post instanceof WP_Post && 'post' === $post->post_type && 'auto-draft' !== $post->post_status && $this->details->find( $id, AccessScope::everything() ) ) {
			$this->sync( $post, false, false );
		}
	}

	/**
	 * A post was deleted forever.
	 *
	 * @param int $id The post.
	 */
	public function on_deleted( int $id ): void {
		$this->details->forget( $id );
		$this->records->forget( $id );
		$this->terms->save( $id, '', array() );
		$this->search->save( $id, '', '' );
		$this->bylines->save( $id, array() );
		$this->media_uses->save( $id, array() );
	}

	/**
	 * Brings all our tables up to date for one article.
	 *
	 * @param WP_Post $post             The post.
	 * @param bool    $is_edit          It was edited outside of the Newsroom.
	 * @param bool    $may_change_stage False when only sections or topics changed. WordPress does that while it saves, before it knows the new status.
	 * @param bool    $is_text_changed  Whether its words are others.
	 */
	public function sync( WP_Post $post, bool $is_edit = false, bool $may_change_stage = true, bool $is_text_changed = false ): void {
		$row    = $this->details->find( $post->ID, AccessScope::everything() );
		$copies = ArticleRecords::describe_copies( $post, ArticleStage::tryFrom( $row['stage'] ?? '' ) ?? ArticleStage::Writing, $row['main_section_id'] ?? 0 );
		if ( $row && ! $may_change_stage ) {
			$copies['stage'] = $row['stage'];
		}
		if ( $row && ! $this->runner->is_running() && get_current_user_id() > 0 ) {
			// In the Newsroom ArticleWriter does it.
			$copies['stage'] = PublishingRules::find_stage(
				array(
					'stage'       => $copies['stage'],
					'post_status' => $copies['post_status'],
				) + $row,
				$copies['main_section_id'],
				$is_text_changed,
				Actor::from_request( Surface::WordPressAdmin )
			)->value;
		}
		if ( $row ) {
			$this->details->update_copies( $post->ID, $copies, $is_edit );
		} else {
			$created = '0000-00-00 00:00:00' === $post->post_date_gmt ? gmdate( 'Y-m-d H:i:s' ) : $post->post_date_gmt;
			$this->details->insert( array( 'id' => $post->ID ) + $copies + ArticleRecords::get_start_values() + array( 'created_at' => $created ) );
			$this->add_first_byline( $post );
		}
		$this->records->forget( $post->ID );
		$row          = $copies + ( $row ?? ArticleRecords::get_start_values() );
		$is_listed    = ArticleVisibility::is_listed( $post, $row );
		$published_at = (string) $row['published_at'];
		$this->terms->save( $post->ID, $published_at, $is_listed ? self::find_terms( $post->ID ) : array() );
		$this->search->save( $post->ID, $published_at, $is_listed ? $this->collect_words( $post ) : '' );
		$this->media_uses->save( $post->ID, self::find_files( $post, $row ) );
	}

	/**
	 * An article from before Pressylo, or from another app, has the name of its
	 * account.
	 *
	 * @param WP_Post $post The post.
	 */
	private function add_first_byline( WP_Post $post ): void {
		$profile_id = $this->bylines->get_for( array( $post->ID ) ) ? 0 : $this->authors->get_id_for_user( (int) $post->post_author );
		if ( $profile_id ) {
			$this->bylines->save(
				$post->ID,
				array(
					array(
						'author_profile_id' => $profile_id,
						'credit_role'       => CreditRole::Reporter->value,
					),
				)
			);
		}
	}

	/**
	 * Sections with those above them, and topics.
	 *
	 * @param int $id The post.
	 * @return list<int>
	 */
	private static function find_terms( int $id ): array {
		$sections = wp_get_post_categories( $id );
		$sections = is_array( $sections ) ? $sections : array();
		$all      = $sections;
		foreach ( $sections as $section_id ) {
			$all = array( ...$all, ...get_ancestors( $section_id, Terms::SECTION, 'taxonomy' ) );
		}
		$topics = wp_get_post_tags( $id, array( 'fields' => 'ids' ) );
		return array_values( array_unique( array_map( intval( ... ), array( ...$all, ...( is_array( $topics ) ? $topics : array() ) ) ) ) );
	}

	/**
	 * All words by which readers find it.
	 *
	 * @param WP_Post $post The post.
	 */
	private function collect_words( WP_Post $post ): string {
		$names = array_column( $this->bylines->get_for( array( $post->ID ) )[ $post->ID ] ?? array(), 'display_name' );
		return implode( ' ', array( $post->post_title, ArticleText::strip( $post->post_excerpt ), implode( ' ', $names ), ArticleText::strip( $post->post_content ) ) );
	}

	/**
	 * Files in the text, the main picture and the main video or gallery.
	 *
	 * @param WP_Post              $post The post.
	 * @param array<string, mixed> $row  Its row.
	 * @return list<int>
	 */
	private static function find_files( WP_Post $post, array $row ): array {
		$lead = $row['lead_media'];
		$ids  = array( (int) get_post_thumbnail_id( $post ), (int) ( $lead['attachment_id'] ?? 0 ), ...array_map( intval( ... ), $lead['attachment_ids'] ?? array() ), ...ArticleText::find_files( $post->post_content ) );
		return array_values( array_unique( array_filter( $ids ) ) );
	}
}
