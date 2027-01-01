<?php
/**
 * Tests of rare but real moments in the life of an article.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Modules;

use Pressylo\Modules\Articles\ArticleDetailsRepository;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Data\ListQuery;

/**
 * Times, sections and people that change while an article waits.
 */
final class PublishingEdgesTest extends NewsroomTestCase {

	public function test_what_is_over_is_not_published(): void {
		$this->open_session( $this->editor );
		$id = $this->write( array( 'expires_at' => gmdate( DATE_ATOM, time() + HOUR_IN_SECONDS ) ) )['id'];
		self::assertSame( 'is_over', $this->run_refused( 'articles.schedule_article', array( 'publish_at' => gmdate( DATE_ATOM, time() + DAY_IN_SECONDS ) ) + $this->refer( $id ) )->error_code );
		$this->act( 'articles.publish_article', $id );
		self::assertSame( 'publish', get_post_status( $id ) );
	}

	public function test_a_plan_that_was_taken_back_leaves_no_day(): void {
		$this->open_session( $this->editor );
		$id = $this->write()['id'];
		$this->act( 'articles.schedule_article', $id, array( 'publish_at' => gmdate( DATE_ATOM, time() + DAY_IN_SECONDS ) ) );
		$this->act( 'articles.unpublish_article', $id, array( 'reason' => 'Not ready' ) );
		self::assertSame( '0000-00-00 00:00:00', get_post( $id )->post_date_gmt ?? '' );
		$this->act( 'articles.publish_article', $id );
		self::assertSame( 'publish', get_post_status( $id ) );
		self::assertEqualsWithDelta( time(), (int) get_post_time( 'U', true, $id ), 60 );
	}

	public function test_a_new_section_takes_the_place_of_the_old_one(): void {
		$this->open_session( $this->editor );
		$other = $this->create_other_section();
		$id    = $this->write()['id'];
		$this->act( 'articles.update_article', $id, array( 'main_section_id' => $other ) );
		self::assertSame( array( $other ), wp_get_post_categories( $id ) );
	}

	public function test_lists_also_reach_what_has_no_day(): void {
		$this->publish();
		$this->open_session( $this->editor );
		foreach ( range( 1, 4 ) as $number ) {
			$this->write( array( 'headline' => "Draft {$number}" ) );
		}
		$details = self::get( ArticleDetailsRepository::class );
		$all     = $details->count( AccessScope::everything() );
		foreach ( array( true, false ) as $is_descending ) {
			$found  = array();
			$cursor = '';
			do {
				$page   = $details->list( AccessScope::everything(), new ListQuery( sort: 'published', is_descending: $is_descending, limit: 2, cursor: $cursor ) );
				$found  = array( ...$found, ...array_column( $page->rows, 'id' ) );
				$cursor = (string) $page->next_cursor;
			} while ( '' !== $cursor && count( $found ) <= $all );
			self::assertCount( $all, array_unique( $found ) );
			self::assertCount( $all, $found );
		}
	}

	public function test_articles_of_a_deleted_account_follow_to_the_new_one(): void {
		require_once ABSPATH . 'wp-admin/includes/user.php';
		$reporter = $this->create_person( 'reporter' );
		$this->open_session( $reporter );
		$id = $this->write()['id'];
		$this->sign_in();
		wp_delete_user( $reporter->ID, $this->editor->ID );
		self::assertSame( $this->editor->ID, self::get( ArticleDetailsRepository::class )->find( $id, AccessScope::everything() )['author_id'] ?? 0 );
	}
}
