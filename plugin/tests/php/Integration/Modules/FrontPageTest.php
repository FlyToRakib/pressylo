<?php
/**
 * Tests of the planner for the front page and of the breaking news bar.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Modules;

use Pressylo\Modules\FrontPage\PagePlans;

/**
 * Drafts, publishing, older versions and rights.
 */
final class FrontPageTest extends NewsroomTestCase {

	/**
	 * Puts an article into a zone and returns the page.
	 */
	private function place( int $article_id, array $more = array(), string $zone = 'lead_story' ): array {
		$page = $this->run_action( 'front_page.get_front_page' );
		return $this->run_action(
			'front_page.save_front_page_draft',
			array(
				'version' => $page['version'],
				'zones'   => array(
					array(
						'key'       => $zone,
						'fill_mode' => 'mixed',
						'placed'    => array( array( 'article_id' => $article_id ) + $more ),
					),
				),
			)
		);
	}

	private function publish_page( int $version, array $more = array() ): array {
		return $this->run_action( 'front_page.publish_front_page', array( 'version' => $version ) + $more );
	}

	private static function find_lead(): array {
		return pressylo_get_front_page()['zones']['lead_story'];
	}

	public function test_readers_see_a_page_only_after_it_is_published(): void {
		$old = $this->publish( array( 'headline' => 'The older story' ) );
		$new = $this->publish( array( 'headline' => 'The newer story' ) );
		self::assertSame( array( $new ), self::find_lead()['articles'] );

		$page = $this->place( $old, array( 'headline' => 'Only on this page' ) );
		self::assertTrue( $page['is_draft'] );
		self::assertSame( array( $new ), self::find_lead()['articles'] );

		$page = $this->publish_page( $page['version'] );
		self::assertFalse( $page['is_draft'] );
		self::assertSame( array( $old ), self::find_lead()['articles'] );
		self::assertSame( array( $old => 'Only on this page' ), self::find_lead()['headlines'] );
	}

	public function test_a_chosen_article_that_is_not_public_leaves_no_gap(): void {
		$chosen = $this->publish();
		$other  = $this->publish();
		$this->publish_page( $this->place( $chosen )['version'] );
		self::assertSame( array( $chosen ), self::find_lead()['articles'] );
		$this->act( 'articles.unpublish_article', $chosen );
		self::assertSame( array( $other ), self::find_lead()['articles'] );
	}

	public function test_an_article_leaves_when_its_time_is_over(): void {
		$chosen = $this->publish();
		$newest = $this->publish();
		$page   = $this->place( $chosen, array( 'pinned_until' => gmdate( DATE_ATOM, time() - 60 ) ) );
		$this->publish_page( $page['version'] );
		self::assertSame( array( $newest ), self::find_lead()['articles'] );
	}

	public function test_a_page_is_published_at_its_time(): void {
		$chosen  = $this->publish();
		$newest  = $this->publish();
		$page    = $this->place( $chosen );
		$refused = $this->run_refused(
			'front_page.publish_front_page',
			array(
				'version'      => $page['version'],
				'goes_live_at' => gmdate( DATE_ATOM, time() - 60 ),
			)
		);
		self::assertSame( 'invalid_input', $refused->error_code );
		$page = $this->publish_page( $page['version'], array( 'goes_live_at' => gmdate( DATE_ATOM, time() + 2 ) ) );
		self::assertNotNull( $page['goes_live_at'] );
		self::get( PagePlans::class )->do_what_is_due();
		self::assertSame( array( $newest ), self::find_lead()['articles'] );
		sleep( 3 );
		self::get( PagePlans::class )->do_what_is_due();
		self::assertSame( array( $chosen ), self::find_lead()['articles'] );
	}

	public function test_an_older_page_comes_back(): void {
		$first  = $this->publish();
		$second = $this->publish();
		$this->publish_page( $this->place( $first )['version'] );
		$this->publish_page( $this->place( $second )['version'] );
		self::assertSame( array( $second ), self::find_lead()['articles'] );
		$versions = $this->run_action( 'front_page.list_front_page_versions' )['versions'];
		self::assertCount( 2, $versions );
		self::assertTrue( $versions[0]['is_live'] );
		$this->run_action( 'front_page.restore_front_page_version', array( 'version_id' => $versions[1]['id'] ) );
		self::assertSame( array( $first ), self::find_lead()['articles'] );
	}

	public function test_two_people_do_not_overwrite_each_other(): void {
		$id   = $this->publish();
		$page = $this->place( $id );
		$this->place( $id );
		$error = $this->run_refused(
			'front_page.save_front_page_draft',
			array(
				'version' => $page['version'],
				'zones'   => array(),
			)
		);
		self::assertSame( 'edit_conflict', $error->error_code );
	}

	public function test_a_draft_can_be_thrown_away(): void {
		$chosen = $this->publish();
		$this->publish();
		$page = $this->place( $chosen );
		$page = $this->run_action( 'front_page.discard_front_page_draft', array( 'version' => $page['version'] ) );
		self::assertFalse( $page['is_draft'] );
		self::assertSame( array(), array_column( $page['zones'], 'placed', 'key' )['lead_story'] );
	}

	public function test_zones_move_and_disappear(): void {
		for ( $number = 1; $number <= 12; $number++ ) {
			$this->publish( array( 'headline' => "Story {$number}" ) );
		}
		$page  = $this->run_action( 'front_page.get_front_page' );
		$zones = array_map( static fn( array $zone ): array => array( 'key' => $zone['key'] ), $page['zones'] );
		foreach ( $zones as $place => $zone ) {
			if ( 'latest' === $zone['key'] ) {
				$zones[ $place ]['is_hidden'] = true;
			}
		}
		$page = $this->run_action(
			'front_page.save_front_page_draft',
			array(
				'version' => $page['version'],
				'zones'   => $zones,
			)
		);
		$this->publish_page( $page['version'] );
		self::assertArrayNotHasKey( 'latest', pressylo_get_front_page()['zones'] );
		self::assertArrayHasKey( 'lead_story', pressylo_get_front_page()['zones'] );
	}

	public function test_a_section_has_its_own_page(): void {
		$old = $this->publish();
		$this->publish();
		$key  = "section_{$this->section_id}";
		$page = $this->run_action( 'front_page.get_front_page', array( 'page_key' => $key ) );
		$page = $this->run_action(
			'front_page.save_front_page_draft',
			array(
				'page_key' => $key,
				'version'  => $page['version'],
				'zones'    => array(
					array(
						'key'       => 'lead_story',
						'fill_mode' => 'mixed',
						'placed'    => array( array( 'article_id' => $old ) ),
					),
				),
			)
		);
		$this->publish_page( $page['version'], array( 'page_key' => $key ) );
		self::assertSame( array( $old ), pressylo_get_section_page( $this->section_id )['zones']['lead_story']['articles'] );
	}

	public function test_a_reporter_does_not_arrange_the_page(): void {
		$this->open_session( $this->reporter );
		self::assertSame( 'permission_denied', $this->run_refused( 'front_page.get_front_page' )->error_code );
		$refused = $this->run_refused(
			'front_page.update_breaking_bar',
			array(
				'version' => 0,
				'items'   => array(),
			)
		);
		self::assertSame( 'permission_denied', $refused->error_code );
	}

	public function test_breaking_news_come_and_go(): void {
		$id = $this->publish( array( 'headline' => 'Bridge closed' ) );
		self::assertSame( array(), pressylo_get_breaking_items() );
		$bar = $this->run_action(
			'front_page.update_breaking_bar',
			array(
				'version' => 0,
				'items'   => array(
					array( 'article_id' => $id ),
					array(
						'text'    => 'Schools stay closed',
						'ends_at' => gmdate( DATE_ATOM, time() + HOUR_IN_SECONDS ),
					),
					array(
						'text'    => 'This is over',
						'ends_at' => gmdate( DATE_ATOM, time() - 60 ),
					),
				),
			)
		);
		self::assertSame( 1, $bar['version'] );
		self::assertSame( array( 'Bridge closed', 'Schools stay closed' ), array_column( pressylo_get_breaking_items(), 'text' ) );
		$refused = $this->run_refused(
			'front_page.update_breaking_bar',
			array(
				'version' => 0,
				'items'   => array(),
			)
		);
		self::assertSame( 'edit_conflict', $refused->error_code );

		$this->act( 'articles.unpublish_article', $id );
		self::assertSame( array( 'Schools stay closed' ), array_column( pressylo_get_breaking_items(), 'text' ) );
	}

	public function test_the_bar_moves_as_editors_want_it(): void {
		$this->open_session( $this->editor );
		$look = array(
			'motion'  => 'slide',
			'seconds' => 5,
			'speed'   => 'normal',
			'has_dot' => true,
		);
		self::assertSame( $look, pressylo_get_breaking_look() );
		$own = array(
			'motion'  => 'scroll',
			'seconds' => 8,
			'speed'   => 'fast',
			'has_dot' => false,
		);
		$bar = $this->run_action(
			'front_page.update_breaking_bar',
			$own + array(
				'version' => 0,
				'items'   => array(),
			)
		);
		self::assertSame( $own, array_intersect_key( $bar, $own ) );
		self::assertSame( $own, pressylo_get_breaking_look() );

		// Who sends only messages changes nothing else, and neither does a new article.
		$this->run_action(
			'front_page.update_breaking_bar',
			array(
				'version' => 1,
				'items'   => array( array( 'text' => 'Schools stay closed' ) ),
			)
		);
		$this->publish(
			array(
				'headline'    => 'Strong earthquake',
				'is_breaking' => true,
			)
		);
		self::assertSame( $own, pressylo_get_breaking_look() );

		$refused = $this->run_refused(
			'front_page.update_breaking_bar',
			array(
				'version' => 3,
				'seconds' => 1,
				'items'   => array(),
			)
		);
		self::assertSame( 'invalid_input', $refused->error_code );
	}

	public function test_a_breaking_article_enters_the_bar_by_itself(): void {
		$id = $this->publish(
			array(
				'headline'    => 'Strong earthquake',
				'is_breaking' => true,
			)
		);
		self::assertSame( array( $id ), array_column( pressylo_get_breaking_items(), 'article_id' ) );
	}

	public function test_nobody_reads_headlines_of_other_sections_here(): void {
		$this->open_session( $this->editor );
		$secret = $this->write( array( 'headline' => 'A secret plan' ) )['id'];
		$own    = $this->create_other_section();
		$this->open_limited_session( $own );
		$bar = array(
			'version' => $this->run_action( 'front_page.get_breaking_bar' )['version'],
			'items'   => array( array( 'article_id' => $secret ) ),
		);
		self::assertSame( 'invalid_input', $this->run_refused( 'front_page.update_breaking_bar', $bar )->error_code );
		$page = array(
			'page_key' => "section_{$own}",
			'version'  => 0,
			'zones'    => array(
				array(
					'key'       => 'lead_story',
					'fill_mode' => 'mixed',
					'placed'    => array( array( 'article_id' => $secret ) ),
				),
			),
		);
		self::assertSame( 'invalid_input', $this->run_refused( 'front_page.save_front_page_draft', $page )->error_code );
		$this->open_session( $this->editor );
		$this->run_action( 'front_page.save_front_page_draft', $page );
		$this->run_action( 'front_page.update_breaking_bar', $bar );
		$this->open_limited_session( $own );
		self::assertSame( array( '' ), array_column( $this->run_action( 'front_page.get_breaking_bar' )['items'], 'headline' ) );
		$zones = array_column( $this->run_action( 'front_page.get_front_page', array( 'page_key' => "section_{$own}" ) )['zones'], null, 'key' );
		self::assertSame( array( '' ), array_column( $zones['lead_story']['placed'], 'headline' ) );
	}
}
