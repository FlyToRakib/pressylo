<?php
/**
 * Tests of analytics.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Modules;

use Pressylo\Modules\Analytics\ArticleStatRepository;
use Pressylo\Modules\Analytics\MetricEventRepository;
use Pressylo\Modules\Analytics\OldNumbers;
use Pressylo\Modules\Analytics\VisitCounting;
use Pressylo\Modules\Analytics\VisitProcessor;
use Pressylo\Modules\Analytics\VisitReceiver;
use Pressylo\Modules\Analytics\VisitSource;
use Pressylo\Modules\Analytics\WeeklyReport;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Cache\PreparedLists;
use Pressylo\Platform\Settings\SettingsRepository;

/**
 * From the message of a browser to the report.
 */
final class AnalyticsTest extends NewsroomTestCase {

	protected function setUp(): void {
		parent::setUp();
		self::get( SettingsRepository::class )->update(
			'analytics',
			array(
				'is_counting'  => true,
				'counts_every' => 1,
				'hides_people' => true,
			)
		);
		self::get( PreparedLists::class )->mark_as_old();
	}

	/**
	 * Sends what a browser sends, and adds it up.
	 */
	private function visit( int $article_id, array $more = array(), string $person = 'anna' ): void {
		$message = VisitReceiver::read(
			array(
				'ads'  => array(),
				'view' => $more + array(
					'article'  => $article_id,
					'first'    => true,
					'seconds'  => 40,
					'depth'    => 80,
					'device'   => 'phone',
					'host'     => 'www.google.co.uk',
					'medium'   => '',
					'campaign' => '',
					'term'     => '',
				),
			)
		);
		self::assertNotNull( $message );
		self::get( MetricEventRepository::class )->add( VisitCounting::mark_visitor( $person, 'Browser' ), $message );
	}

	private function report( string $name = 'get_newsroom_overview', array $more = array() ): array {
		self::get( VisitProcessor::class )->run();
		self::get( PreparedLists::class )->mark_as_old();
		$today = (string) wp_date( 'Y-m-d' );
		return $this->run_action(
			"analytics.{$name}",
			$more + array(
				'from'  => $today,
				'until' => $today,
			)
		);
	}

	public function test_visits_become_numbers(): void {
		$id = $this->publish( array( 'headline' => 'River' ) );
		$this->visit( $id );
		$this->visit(
			$id,
			array(
				'device'  => 'desktop',
				'host'    => 'chatgpt.com',
				'seconds' => 20,
				'depth'   => 40,
			),
			'ben'
		);
		// The same page again, some minutes later: more time, but no new view.
		$this->visit(
			$id,
			array(
				'first'   => false,
				'seconds' => 30,
				'depth'   => 0,
			),
			'ben'
		);
		$report = $this->report( 'get_article_report', array( 'article_id' => $id ) );
		self::assertSame( array( 2, 2, 45, 60, 50 ), array_values( array_intersect_key( $report['total'], array_flip( array( 'views', 'visits', 'average_seconds', 'average_depth', 'phone_percent' ) ) ) ) );
		self::assertEqualsCanonicalizing( array( 'search', 'ai' ), array_column( $report['sources'], 'key' ) );
		self::assertSame( array( $id ), array_slice( pressylo_get_most_read( array( 'limit' => 1 ) ), 0, 1 ) );
		self::assertSame( 0, count( self::read_rows( 'metric_events' ) ) );
	}

	public function test_a_visit_goes_on_inside_the_website(): void {
		$id = $this->publish( array( 'headline' => 'Bridge' ) );
		$this->visit(
			$id,
			array(
				'isInside' => true,
				'host'     => '',
			)
		);
		$total = $this->report( 'get_article_report', array( 'article_id' => $id ) )['total'];
		self::assertSame( array( 1, 0 ), array( $total['views'], $total['visits'] ) );
	}

	public function test_wrong_messages_and_repetitions_do_not_count(): void {
		self::assertNull(
			VisitReceiver::read(
				array(
					'ads'  => array(),
					'view' => array( 'article' => '1' ),
				)
			)
		);
		self::assertNull(
			VisitReceiver::read(
				array(
					'ads'  => array(),
					'view' => array(
						'article' => -1,
						'seconds' => 1,
						'depth'   => 1,
						'device'  => 'phone',
					),
				)
			)
		);
		$id = $this->publish( array( 'headline' => 'Repeated' ) );
		for ( $turn = 0; $turn < 10; $turn++ ) {
			$this->visit( $id, array( 'seconds' => 999999 ) );
		}
		$total = $this->report( 'get_article_report', array( 'article_id' => $id ) )['total'];
		self::assertSame( array( 3, 1800 ), array( $total['views'], $total['average_seconds'] ) );
	}

	public function test_a_flood_from_one_connection_is_not_kept(): void {
		$receiver = self::get( VisitReceiver::class );
		$click    = array(
			'ads' => array(
				array(
					'id'     => 1,
					'slot'   => 'section_top',
					'device' => 'phone',
					'what'   => 'click',
				),
			),
		);
		for ( $number = 0; $number < 30; $number++ ) {
			$receiver->keep( '203.0.113.7', "Browser {$number}", $click );
		}
		self::assertCount( 20, self::read_rows( 'metric_events' ) );
	}

	public function test_only_a_part_is_counted_on_busy_websites(): void {
		self::get( SettingsRepository::class )->update( 'analytics', array( 'counts_every' => 10 ) );
		$id = $this->publish( array( 'headline' => 'Busy' ) );
		$this->visit( $id );
		$report = $this->report( 'get_article_report', array( 'article_id' => $id ) );
		self::assertTrue( $report['is_estimate'] );
		self::assertSame( array( 10, 40 ), array( $report['total']['views'], $report['total']['average_seconds'] ) );
	}

	public function test_a_reporter_sees_only_own_articles(): void {
		$other = $this->publish( array( 'headline' => 'Of somebody else' ) );
		$this->visit( $other );
		self::get( VisitProcessor::class )->run();
		$this->open_session( $this->reporter );
		$report = $this->report();
		self::assertNotContains( 'Of somebody else', array_column( $report['articles'], 'label' ) );
		self::assertSame( array( array(), array() ), array( $report['authors'], $report['terms'] ) );
		$today = (string) wp_date( 'Y-m-d' );
		self::assertSame(
			'not_found',
			$this->run_refused(
				'analytics.get_article_report',
				array(
					'article_id' => $other,
					'from'       => $today,
					'until'      => $today,
				)
			)->error_code
		);
	}

	public function test_search_words_are_shown_when_several_people_used_them(): void {
		$this->open_session( $this->editor );
		// Long numbers would be hidden.
		$word = 'flood ' . strtr( bin2hex( random_bytes( 3 ) ), '0123456789', 'ghijklmnop' );
		foreach ( array( 'anna', 'ben', 'cara' ) as $person ) {
			$this->visit( 0, array( 'term' => strtoupper( $word ) ), $person );
		}
		$this->visit( 0, array( 'term' => 'anna@example.com' ) );
		$terms = array_column( $this->report()['terms'], 'searches', 'term' );
		self::assertSame( 3, $terms[ $word ] );
		self::assertArrayNotHasKey( 'anna@example.com', $terms );
	}

	public function test_sources_are_groups(): void {
		$found = array();
		foreach ( array( '', 'news.google.com', 'google.com.bd', 'l.facebook.com', 'www.perplexity.ai', 'example.com', 'notx.com', 'com.google.android.googlequicksearchbox' ) as $host ) {
			$found[] = VisitSource::find( $host, '' )->value;
		}
		self::assertSame( array( 'direct', 'news', 'search', 'social', 'ai', 'other', 'other', 'discover' ), $found );
		self::assertSame( 'newsletter', VisitSource::find( 'mail.google.com', 'email' )->value );
	}

	public function test_old_days_become_months(): void {
		$id    = $this->publish( array( 'headline' => 'Old' ) );
		$stats = self::get( ArticleStatRepository::class );
		$row   = array(
			'article_id'   => $id,
			'view_count'   => 2,
			'visit_count'  => 1,
			'read_seconds' => 60,
			'scroll_sum'   => 100,
			'phone_count'  => 1,
		);
		$stats->add( array( array( 'stat_on' => '2020-02-01' ) + $row, array( 'stat_on' => '2020-02-14' ) + $row, array( 'stat_on' => '2020-02-29' ) + $row ) );
		delete_option( 'pressylo_numbers_joined_until' );
		self::get( OldNumbers::class )->run();
		$days = $stats->sum( 'day', '2020-02-01', '2020-02-29', AccessScope::everything(), $id );
		self::assertSame( array( array( '2020-02-01', 6, 3, 180 ) ), array_map( static fn( array $line ): array => array( $line['key'], $line['views'], $line['visits'], $line['seconds'] ), $days ) );
		$stats->forget( $id );
	}

	public function test_production_is_counted_without_readers(): void {
		self::get( SettingsRepository::class )->update( 'analytics', array( 'is_counting' => false ) );
		$this->open_session( $this->editor );
		$before = $this->report( 'get_production_report' );
		$this->publish( array( 'headline' => 'Work' ) );
		$after = $this->report( 'get_production_report' );
		self::assertSame( $before['articles'] + 1, $after['articles'] );
		self::assertNotEmpty( $after['people'] );
		self::assertContains( $this->section_id, array_map( intval( ... ), array_column( $after['sections'], 'key' ) ) );
		self::assertSame( array(), pressylo_get_most_read() );
	}

	public function test_the_weekly_report_is_sent_once(): void {
		update_option( 'pressylo_weekly_report', '2020-01' );
		$sent = 0;
		$note = static function () use ( &$sent ): void {
			++$sent;
		};
		add_action( 'pressylo_week_ended', $note );
		WeeklyReport::start();
		WeeklyReport::start();
		remove_action( 'pressylo_week_ended', $note );
		self::assertSame( 1, $sent );
	}
}
