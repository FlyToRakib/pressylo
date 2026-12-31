<?php
/**
 * Tests of advertising.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Modules;

use Pressylo\Modules\Advertising\AdCatalog;
use Pressylo\Modules\Advertising\AdClock;
use Pressylo\Modules\Advertising\AdNetworks;
use Pressylo\Modules\Advertising\AdPage;
use Pressylo\Modules\Advertising\AdPlacementRules;
use Pressylo\Modules\Advertising\AdSettings;
use Pressylo\Modules\Advertising\AdSlots;
use Pressylo\Modules\Advertising\AdSlotView;
use Pressylo\Modules\Advertising\AdStatRepository;
use Pressylo\Modules\Advertising\AdStopList;
use Pressylo\Modules\Advertising\CampaignRepository;
use Pressylo\Modules\Advertising\GoogleAds;
use Pressylo\Modules\Advertising\Targeting;
use Pressylo\Modules\Analytics\MetricEventRepository;
use Pressylo\Modules\Analytics\VisitProcessor;
use Pressylo\Modules\Analytics\VisitReceiver;
use Pressylo\Modules\Articles\ArticleRecords;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Access\RoleAssignment;
use Pressylo\Platform\Access\RoleAssignmentRepository;
use Pressylo\Platform\Access\ScopeType;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Actions\ActionRunner;
use Pressylo\Platform\Cache\PreparedLists;
use Pressylo\Theme\PublicPages;
use WP_Query;
use WP_User;

/**
 * From the first order over views and clicks to the credit note.
 */
final class AdvertisingTest extends NewsroomTestCase {

	/**
	 * Leads the ad team.
	 *
	 * @var WP_User
	 */
	private WP_User $manager;

	/**
	 * Sells ads.
	 *
	 * @var WP_User
	 */
	private WP_User $seller;

	protected function setUp(): void {
		parent::setUp();
		$this->manager = $this->create_person( 'advertising_manager' );
		$this->seller  = $this->create_person( 'advertising_sales' );
		update_option( 'pressylo_advertising_settings', array( 'is_active' => true ) );
		update_option( 'pressylo_analytics_settings', array( 'is_counting' => true ) );
		$this->open_session( $this->manager );
	}

	protected function tearDown(): void {
		wp_reset_query(); // phpcs:ignore WordPress.WP.DiscouragedFunctions.wp_reset_query_wp_reset_query -- The test has changed the main query.
		parent::tearDown();
	}

	private function add_advertiser( array $input = array() ): array {
		return $this->run_action(
			'advertising.create_advertiser',
			$input + array(
				'name'  => 'Shop',
				'email' => 'shop@example.com',
			)
		);
	}

	private function add_campaign( int $advertiser_id, array $input = array() ): array {
		return $this->run_action(
			'advertising.create_campaign',
			$input + array(
				'name'          => 'Summer',
				'advertiser_id' => $advertiser_id,
				'slot_keys'     => array( 'article_end' ),
			)
		);
	}

	private function add_ad( int $campaign_id, array $input = array() ): array {
		return $this->run_action(
			'advertising.submit_creative',
			$input + array(
				'campaign_id'   => $campaign_id,
				'creative_type' => 'text',
				'headline'      => 'Everything for half the price',
				'target_url'    => 'https://example.com/shop',
			)
		);
	}

	/**
	 * Makes a campaign with an approved ad that runs.
	 *
	 * @return array{0: array<string, mixed>, 1: array<string, mixed>}
	 */
	private function run_campaign( array $input = array() ): array {
		$campaign = $this->add_campaign( $this->add_advertiser()['id'], $input );
		$ad       = $this->approve( $this->add_ad( $campaign['id'] ) );
		return array( $this->change( 'start_campaign', $campaign ), $ad );
	}

	private function approve( array $ad ): array {
		return $this->run_action(
			'advertising.approve_creative',
			array(
				'creative_id' => $ad['id'],
				'version'     => $ad['version'],
			)
		);
	}

	private function change( string $action, array $campaign, array $more = array() ): array {
		return $this->run_action( "advertising.{$action}", $this->refer_to( $campaign ) + $more );
	}

	private function refer_to( array $campaign ): array {
		return array(
			'campaign_id' => $campaign['id'],
			'version'     => $this->run_action( 'advertising.get_campaign', array( 'campaign_id' => $campaign['id'] ) )['version'],
		);
	}

	/**
	 * What stands in a place on the page of an article.
	 */
	private function render( int $article_id, string $slot = 'article_end' ): string {
		wp_set_current_user( 0 );
		self::get( PreparedLists::class )->mark_as_old();
		$GLOBALS['wp_query'] = new WP_Query( array( 'p' => $article_id ) );
		$rules               = new AdPlacementRules( self::get( AdSettings::class ), self::get( ArticleRecords::class ), self::get( PublicPages::class ) );
		self::get( AdSlots::class )->forget();
		return ( new AdSlotView( $rules, self::get( AdSlots::class ), self::get( AdCatalog::class ), self::get( AdSettings::class ), self::get( AdNetworks::class ), self::get( AdStopList::class ), self::get( Policy::class ) ) )->render( $slot );
	}

	private function count_visit( int $ad_id, string $visitor, array $what, string $slot = 'article_end' ): void {
		$ads = array_map(
			static fn( string $kind ): array => array(
				'id'     => $ad_id,
				'slot'   => $slot,
				'device' => 'phone',
				'what'   => $kind,
			),
			$what
		);
		self::get( MetricEventRepository::class )->add( str_pad( $visitor, 32, '0' ), array( 'ads' => $ads ) );
	}

	public function test_an_ad_is_approved_shown_and_stopped(): void {
		$article = $this->publish( array( 'content' => '<!-- wp:paragraph --><p>' . str_repeat( 'Word ', 200 ) . '</p><!-- /wp:paragraph -->' ) );
		$this->open_session( $this->manager );
		$campaign = $this->add_campaign( $this->add_advertiser()['id'] );
		self::assertSame( 'draft', $campaign['status'] );
		$ad = $this->add_ad( $campaign['id'] );
		self::assertSame( 'waiting', $ad['review_status'] );
		self::assertSame( array( $ad['id'] ), $this->read_inbox()['advertising.creatives'] );
		self::assertSame( 'not_ready', $this->run_refused( 'advertising.start_campaign', $this->refer_to( $campaign ) )->error_code );
		self::assertSame( '', $this->render( $article ) );

		$this->open_session( $this->manager );
		$this->approve( $ad );
		self::assertSame( 'running', $this->change( 'start_campaign', $campaign )['status'] );
		self::assertStringContainsString( 'Everything for half the price', $this->render( $article ) );
		self::assertSame( '', $this->render( $article, 'article_inline' ) );

		$this->open_session( $this->manager );
		$this->change( 'pause_campaign', $campaign );
		self::assertSame( '', $this->render( $article ) );
		self::assertSame( array( $campaign['id'] ), self::get( CampaignRepository::class )->find_stopped( 7 ) );
	}

	public function test_a_sponsor_can_have_one_live_blog_or_one_coverage_alone(): void {
		$content = array( 'content' => '<!-- wp:paragraph --><p>' . str_repeat( 'Word ', 200 ) . '</p><!-- /wp:paragraph -->' );
		$live    = $this->publish(
			$content + array(
				'story_format' => 'live_blog',
				'headline'     => 'Election night live',
			)
		);
		$other   = $this->publish( $content + array( 'story_format' => 'live_blog' ) );
		$this->open_session( $this->manager );
		self::assertSame( array( $live ), array_column( $this->run_action( 'advertising.list_sponsor_pages', array( 'search' => 'Election night' ) )['live_blogs'], 'id' ) );
		$hidden = (int) wp_insert_post(
			array(
				'post_title'  => 'Secret plan',
				'post_status' => 'draft',
			)
		);
		$this->open_session( $this->create_person( 'advertising_manager' ) );
		self::assertSame( array( $live ), array_column( $this->run_action( 'advertising.list_sponsor_pages', array( 'live_blog_ids' => array( $hidden, $live ) ) )['live_blogs'], 'id' ) );
		$this->open_session( $this->manager );
		$this->run_campaign( array( 'targeting' => array( 'live_blog_ids' => array( $live ) ) ) );
		self::assertStringContainsString( 'Everything for half the price', $this->render( $live ) );
		self::assertSame( '', $this->render( $other ) );

		$sold = array( 'coverage_ids' => array( 7 ) );
		self::assertTrue( Targeting::matches( $sold, new AdPage( 'coverage', coverage_id: 7 ) ) );
		self::assertFalse( Targeting::matches( $sold, new AdPage( 'coverage', coverage_id: 8 ) ) );
		self::assertFalse( Targeting::matches( $sold, new AdPage( 'front' ) ) );
	}

	/**
	 * Which page the rules see after a query.
	 */
	private static function look_at( array $query ): AdPage {
		$GLOBALS['wp_query'] = new WP_Query( $query );
		return ( new AdPlacementRules( self::get( AdSettings::class ), self::get( ArticleRecords::class ), self::get( PublicPages::class ) ) )->get_page();
	}

	public function test_networks_get_only_pages_with_enough_to_read(): void {
		$write = fn( int $words, array $more = array() ): int => $this->publish( $more + array( 'content' => '<!-- wp:paragraph --><p>' . trim( str_repeat( 'Word ', $words ) ) . '</p><!-- /wp:paragraph -->' ) );
		$ids   = array( $write( 149 ), $write( 150 ) );
		$see   = static fn( int $id ): AdPage => self::look_at( array( 'p' => $id ) );
		wp_set_current_user( 0 );
		self::assertSame( array( false, true ), array( $see( $ids[0] )->allows_networks, $see( $ids[1] )->allows_networks ) );
		$section = array( 'cat' => $this->section_id );
		self::assertFalse( self::look_at( $section )->allows_networks );
		$paid = $write( 300, array( 'is_sponsored' => true ) );
		wp_set_current_user( 0 );
		self::assertSame( '', $see( $paid )->kind, 'Nobody else beside a paid article.' );
		self::assertTrue( self::look_at( $section )->allows_networks );
		self::assertSame( array( 'list', false ), array( self::look_at( array( 's' => 'word' ) )->kind, self::look_at( array( 's' => 'word' ) )->allows_networks ) );
		self::assertSame( '', self::look_at( array( 's' => 'zzzqqq' ) )->kind );
		self::assertSame( '', self::look_at( array( 'error' => '404' ) )->kind );
		$page = (int) wp_insert_post(
			array(
				'post_type'   => 'page',
				'post_title'  => 'Privacy',
				'post_status' => 'publish',
			)
		);
		self::assertSame( 'page', self::look_at( array( 'page_id' => $page ) )->kind );
		update_option( 'wp_page_for_privacy_policy', $page );
		self::assertSame( '', self::look_at( array( 'page_id' => $page ) )->kind );
		delete_option( 'wp_page_for_privacy_policy' );
	}

	public function test_what_stays_on_the_screen_is_narrow_and_not_from_google(): void {
		foreach ( self::get( AdNetworks::class )->get_all() as $network ) {
			self::assertContains( 'phone_sticky', $network->forbidden_slots );
			self::assertContains( 'newsletter_inline', $network->forbidden_slots );
		}
		foreach ( self::get( AdSlots::class )->get_all() as $slot ) {
			if ( str_ends_with( $slot['key'], '_side' ) ) {
				foreach ( $slot['sizes']['desktop'] ?? array() as $size ) {
					self::assertLessThanOrEqual( 300, (int) $size, $slot['key'] );
				}
			}
		}
	}

	public function test_old_days_become_one_row_for_each_month(): void {
		list( $campaign, $ad ) = $this->run_campaign();
		$stats                 = self::get( AdStatRepository::class );
		$row                   = array(
			'campaign_id'    => $campaign['id'],
			'creative_id'    => $ad['id'],
			'slot_key'       => 'article_end',
			'device'         => 'phone',
			'loaded_count'   => 5,
			'viewable_count' => 3,
			'click_count'    => 1,
		);
		foreach ( array( '2020-02-01', '2020-02-10', '2020-02-29', '2020-03-02' ) as $day ) {
			$stats->add( array( array( 'stat_on' => $day ) + $row ) );
		}
		self::assertTrue( $stats->join_oldest_month( '2020-03-01' ) );
		self::assertFalse( $stats->join_oldest_month( '2020-03-01' ) );
		$rows = array_column( self::read_rows( 'ad_daily_stats' ), 'loaded_count', 'stat_on' );
		ksort( $rows );
		self::assertSame(
			array(
				'2020-02-01' => 15,
				'2020-03-02' => 5,
			),
			array_map( intval( ... ), $rows )
		);
	}

	public function test_an_article_can_refuse_ads(): void {
		$this->run_campaign();
		$article = $this->publish( array( 'ad_mode' => 'none' ) );
		self::assertSame( '', $this->render( $article ) );
	}

	public function test_a_paid_article_shows_only_its_sponsor(): void {
		list( $campaign ) = $this->run_campaign();
		$other            = $this->add_advertiser( array( 'name' => 'Bank' ) );
		$article          = $this->publish(
			array(
				'is_sponsored' => true,
				'sponsor_id'   => $other['id'],
			)
		);
		self::assertSame( '', $this->render( $article ) );
		self::assertSame( array( 'name' => 'Bank' ), pressylo_get_article( $article )['sponsor'] );
		$article = $this->publish(
			array(
				'is_sponsored' => true,
				'sponsor_id'   => $campaign['advertiser_id'],
			)
		);
		self::assertStringContainsString( 'half the price', $this->render( $article ) );
	}

	public function test_views_and_clicks_are_counted_only_once(): void {
		list( $campaign, $ad ) = $this->run_campaign();
		$this->count_visit( $ad['id'], 'a', array( 'loaded', 'viewable', 'viewable', 'click', 'click' ) );
		$this->count_visit( $ad['id'], 'a', array( 'loaded', 'viewable', 'click' ) );
		$this->count_visit( $ad['id'], 'b', array( 'loaded', 'click' ) );
		// It does not stand there, and the other one does not exist.
		$this->count_visit( $ad['id'], 'c', array( 'viewable' ), 'header_top' );
		$this->count_visit( 999999, 'c', array( 'viewable' ) );
		self::get( VisitProcessor::class )->run();
		self::assertSame( array(), self::read_rows( 'metric_events' ) );
		$this->count_visit( $ad['id'], 'a', array( 'click' ) );
		self::get( VisitProcessor::class )->run();

		$today  = current_time( 'Y-m-d' );
		$report = $this->run_action(
			'advertising.get_ad_report',
			array(
				'campaign_id' => $campaign['id'],
				'from'        => $today,
				'until'       => $today,
			)
		);
		self::assertSame(
			array(
				'loaded'   => 3,
				'viewable' => 2,
				'clicks'   => 2,
			),
			$report['total']
		);
		self::assertSame( 'Everything for half the price', $report['creatives'][0]['label'] );
	}

	public function test_a_campaign_ends_when_its_goal_is_reached(): void {
		list( $campaign, $ad ) = $this->run_campaign( array( 'impression_goal' => 2 ) );
		$this->count_visit( $ad['id'], 'a', array( 'viewable' ) );
		$this->count_visit( $ad['id'], 'b', array( 'viewable' ) );
		self::get( VisitProcessor::class )->run();
		self::get( AdClock::class )->run_minute();
		$after = $this->run_action( 'advertising.get_campaign', array( 'campaign_id' => $campaign['id'] ) );
		self::assertSame( 'ended', $after['status'] );
		self::assertSame( 'goal', self::read_rows( 'ad_campaigns' )[0]['stop_reason'] );
	}

	public function test_a_message_with_wrong_data_is_refused(): void {
		$ad = array(
			'id'     => 1,
			'slot'   => 'article_end',
			'device' => 'phone',
			'what'   => 'click',
		);
		self::assertSame( array( 'ads' => array( $ad ) ), VisitReceiver::read( array( 'ads' => array( $ad + array( 'more' => 'x' ) ) ) ) );
		foreach ( array( null, 'text', array(), array( 'ads' => array() ), array( 'ads' => array( array( 'what' => 'buy' ) + $ad ) ), array( 'ads' => array( array( 'slot' => '<b>' ) + $ad ) ), array( 'ads' => array( array( 'id' => '1' ) + $ad ) ), array( 'ads' => array_fill( 0, 100, $ad ) ) ) as $wrong ) {
			self::assertNull( VisitReceiver::read( $wrong ) );
		}
	}

	public function test_a_seller_sees_only_own_customers(): void {
		$other = $this->add_advertiser();
		$this->open_session( $this->seller );
		$own = $this->add_advertiser( array( 'name' => 'Own' ) );
		self::assertSame( array( $own['id'] ), array_column( $this->run_action( 'advertising.list_advertisers' )['items'], 'id' ) );
		$campaign = array(
			'name'          => 'Summer',
			'advertiser_id' => $other['id'],
		);
		self::assertSame( 'not_found', $this->run_refused( 'advertising.create_campaign', $campaign )->error_code );
		$campaign = $this->add_campaign( $own['id'] );
		self::assertSame( 'permission_denied', $this->run_refused( 'advertising.start_campaign', $this->refer_to( $campaign ) )->error_code );
	}

	public function test_an_order_becomes_invoices_payments_and_a_credit(): void {
		update_option(
			'pressylo_advertising_settings',
			array(
				'is_active'      => true,
				'tax_rate'       => 1500,
				'invoice_prefix' => 'AD-',
			)
		);
		$advertiser = $this->add_advertiser();
		$order      = $this->run_action(
			'advertising.create_ad_order',
			array(
				'advertiser_id'   => $advertiser['id'],
				'discount_amount' => 10000,
				'is_confirmed'    => true,
				'lines'           => array(
					array(
						'line_type'   => 'other',
						'label'       => 'Printed ad',
						'quantity'    => 2,
						'unit_amount' => 50000,
					),
				),
			)
		);
		self::assertSame( array( 100000, 13500, 103500 ), array( $order['net_amount'], $order['tax_amount'], $order['total_amount'] ) );

		$invoice = $this->run_action( 'advertising.issue_invoice', array( 'order_id' => $order['id'] ) );
		self::assertSame( 'AD-00001', $invoice['invoice_number'] );
		self::assertSame( 103500, $invoice['open_amount'] );
		self::assertSame( 'nothing_open', $this->run_refused( 'advertising.issue_invoice', array( 'order_id' => $order['id'] ) )->error_code );

		$invoice = $this->change_invoice( 'send_invoice', $invoice );
		$this->run_jobs();
		self::assertStringContainsString( 'AD-00001', $this->emails[0]['subject'] );

		$invoice = $this->pay( $invoice, 3500 );
		self::assertSame( 'issued', $invoice['status'] );
		self::assertSame( 'invalid_input', $this->run_refused( 'advertising.record_ad_payment', $this->describe_payment( $invoice, 100001 ) )->error_code );
		$invoice = $this->pay( $invoice, 100000 );
		self::assertSame( 'paid', $invoice['status'] );
		self::assertSame( 'wrong_state', $this->run_refused( 'advertising.cancel_invoice', self::name_invoice( $invoice ) )->error_code );

		$credited = $this->change_invoice( 'credit_invoice', $invoice, array( 'reason' => 'It was not printed' ) );
		self::assertSame( 103500, $credited['credited_amount'] );
		$list = $this->run_action( 'advertising.list_invoices' )['items'];
		self::assertSame( array( 'AD-00002', 'AD-00001' ), array_column( $list, 'invoice_number' ) );
		self::assertSame( -103500, $list[0]['total_amount'] );

		$income = $this->run_action(
			'advertising.get_ad_income',
			array(
				'from'  => current_time( 'Y-m-d' ),
				'until' => current_time( 'Y-m-d' ),
			)
		);
		self::assertSame( 0, $income['net_amount'] );
	}

	private static function name_invoice( array $invoice ): array {
		return array(
			'invoice_id' => $invoice['id'],
			'version'    => $invoice['version'],
		);
	}

	private function change_invoice( string $action, array $invoice, array $more = array() ): array {
		return $this->run_action( "advertising.{$action}", self::name_invoice( $invoice ) + $more );
	}

	private function describe_payment( array $invoice, int $amount ): array {
		return self::name_invoice( $invoice ) + array(
			'paid_on' => current_time( 'Y-m-d' ),
			'amount'  => $amount,
			'method'  => 'bank',
		);
	}

	private function pay( array $invoice, int $amount ): array {
		return $this->run_action( 'advertising.record_ad_payment', $this->describe_payment( $invoice, $amount ) );
	}

	public function test_views_are_billed_only_as_far_as_they_were_delivered(): void {
		list( $campaign, $ad ) = $this->run_campaign(
			array(
				'price_model'     => 'cpm',
				'unit_amount'     => 100000,
				'impression_goal' => 1000,
			)
		);
		$order                 = $this->run_action(
			'advertising.create_ad_order',
			array(
				'advertiser_id' => $campaign['advertiser_id'],
				'is_confirmed'  => true,
				'lines'         => array(
					array(
						'line_type'   => 'campaign',
						'label'       => 'Summer',
						'campaign_id' => $campaign['id'],
						'price_model' => 'cpm',
						'quantity'    => 1000,
						'unit_amount' => 100000,
					),
				),
			)
		);
		self::assertSame( array( 100000, 0 ), array( $order['net_amount'], $order['open_amount'] ) );
		$this->count_visit( $ad['id'], 'a', array( 'viewable' ) );
		$this->count_visit( $ad['id'], 'b', array( 'viewable' ) );
		self::get( VisitProcessor::class )->run();
		self::assertSame( 200, $this->run_action( 'advertising.get_ad_order', array( 'order_id' => $order['id'] ) )['open_amount'] );

		$order = $this->run_action(
			'advertising.cancel_ad_order',
			array(
				'order_id' => $order['id'],
				'version'  => $order['version'],
			)
		);
		self::assertSame( array( 'cancelled', 200 ), array( $order['status'], $order['open_amount'] ) );
		self::assertSame( 'ended', $this->run_action( 'advertising.get_campaign', array( 'campaign_id' => $campaign['id'] ) )['status'] );
	}

	public function test_too_much_sold_is_found_on_its_days(): void {
		$first = gmdate( 'Y-m-d', strtotime( '+2 days' ) );
		$last  = gmdate( 'Y-m-d', strtotime( '+4 days' ) );
		$this->change(
			'update_campaign',
			$this->add_campaign( $this->add_advertiser()['id'] ),
			array(
				'starts_at'       => "{$first} 06:00:00",
				'ends_at'         => "{$last} 18:00:00",
				'impression_goal' => 3000,
			)
		);
		$look = fn(): array => $this->run_action(
			'advertising.get_ad_availability',
			array(
				'from'  => gmdate( 'Y-m-d' ),
				'until' => gmdate( 'Y-m-d', strtotime( '+10 days' ) ),
			)
		);
		$find = static fn( array $answer ): array => array_column( $answer['rooms'], null, 'slot_key' )['article_end'];
		self::assertSame( array( $first, $last ), array( $look()['bookings'][0]['first_day'], $look()['bookings'][0]['last_day'] ) );
		self::assertSame( array( null, array() ), array( $find( $look() )['usual_views'], $find( $look() )['overbooked_days'] ) );
		$for_ai = self::get( ActionRunner::class )->run(
			'advertising.get_ad_availability',
			array(
				'from'  => gmdate( 'Y-m-d' ),
				'until' => gmdate( 'Y-m-d', strtotime( '+10 days' ) ),
			),
			Actor::for_user( get_current_user_id(), Surface::Ai )
		)['bookings'][0];
		self::assertNotSame( '', $look()['bookings'][0]['advertiser_name'] );
		self::assertSame( array( '', '' ), array( $for_ai['name'], $for_ai['advertiser_name'] ), 'No AI service hears who the customers are.' );

		$seen = static fn( int $views, int $days ): array => array(
			array(
				'campaign_id'    => 999,
				'stat_on'        => gmdate( 'Y-m-d', strtotime( "-{$days} days" ) ),
				'creative_id'    => 1,
				'slot_key'       => 'article_end',
				'device'         => 'phone',
				'loaded_count'   => $views,
				'viewable_count' => $views,
				'click_count'    => 0,
			),
		);
		self::get( AdStatRepository::class )->add( $seen( 500, 3 ) );
		self::assertSame( 500, $find( $look() )['usual_views'] );
		self::assertCount( 3, $find( $look() )['overbooked_days'] );
		self::get( AdStatRepository::class )->add( $seen( 9500, 4 ) );
		self::assertSame( array( 5000, array() ), array( $find( $look() )['usual_views'], $find( $look() )['overbooked_days'] ) );
	}

	public function test_the_price_list_has_places_and_other_products(): void {
		update_option(
			'pressylo_advertising_settings',
			array(
				'prices'    => array(
					array(
						'line_type'   => 'notice',
						'label'       => 'Death notice',
						'price_model' => 'fixed',
						'unit_amount' => 150000,
					),
				),
				'discounts' => array(
					array(
						'from_amount' => 1000000,
						'rate'        => 1000,
					),
				),
			)
		);
		$this->run_action(
			'advertising.update_ad_slot',
			array(
				'slot_key'    => 'article_end',
				'version'     => 0,
				'rate_amount' => 90000,
				'rate_model'  => 'cpc',
			)
		);
		$this->open_session( $this->seller );
		$card = $this->run_action( 'advertising.get_rate_card' );
		self::assertSame( array( 90000, 150000 ), array_column( $card['prices'], 'unit_amount' ) );
		self::assertSame( array( 'campaign', 'notice' ), array_column( $card['prices'], 'line_type' ) );
		self::assertSame( 1000, $card['discounts'][0]['rate'] );
	}

	public function test_income_is_shown_by_place_and_seller(): void {
		list( $campaign, $ad ) = $this->run_campaign(
			array(
				'slot_keys'   => array( 'article_end', 'article_inline' ),
				'price_model' => 'cpc',
				'unit_amount' => 500,
				'click_goal'  => 100,
			)
		);
		$order                 = $this->run_action(
			'advertising.create_ad_order',
			array(
				'advertiser_id' => $campaign['advertiser_id'],
				'is_confirmed'  => true,
				'lines'         => array(
					array(
						'line_type'   => 'campaign',
						'label'       => 'Summer',
						'campaign_id' => $campaign['id'],
						'price_model' => 'cpc',
						'quantity'    => 10,
						'unit_amount' => 500,
					),
				),
			)
		);
		$this->count_visit( $ad['id'], 'a', array( 'loaded', 'viewable', 'click' ) );
		$this->count_visit( $ad['id'], 'b', array( 'loaded', 'viewable' ), 'article_inline' );
		self::get( VisitProcessor::class )->run();
		$this->run_action( 'advertising.issue_invoice', array( 'order_id' => $order['id'] ) );
		$days   = array(
			'from'  => current_time( 'Y-m-d' ),
			'until' => current_time( 'Y-m-d' ),
		);
		$income = $this->run_action( 'advertising.get_ad_income', $days );
		self::assertSame( array( 'article_end', 'article_inline' ), array_column( $income['places'], 'key' ) );
		self::assertSame( array( 250, 250 ), array_column( $income['places'], 'net_amount' ) );
		self::assertSame( array( 500 ), array_column( $income['sellers'], 'net_amount' ) );
		$report = $this->run_action( 'advertising.get_ad_report', array( 'campaign_id' => $campaign['id'] ) + $days );
		self::assertSame( array( 500, 2 ), array( $report['earned_amount'], $report['total']['loaded'] ) );
	}

	public function test_an_advertiser_sends_in_only_own_pictures(): void {
		$campaign = $this->add_campaign( $this->add_advertiser()['id'] );
		$other    = $this->add_campaign( $this->add_advertiser( array( 'name' => 'Rival' ) )['id'] );
		$foreign  = self::create_picture( 'Secret plan' );
		$guest    = $this->create_person( 'reader' );
		self::get( RoleAssignmentRepository::class )->save( $guest, array( new RoleAssignment( 'advertiser', ScopeType::Advertiser, array( $campaign['advertiser_id'] ) ) ) );
		$this->open_session( $guest );
		// Only the app may take a file. The WordPress admin would show everybody's.
		self::assertSame( wp_is_serving_rest_request(), current_user_can( 'upload_files' ) );
		$own = self::create_picture( 'Summer sale' );
		self::assertSame( array( $own ), array_column( $this->run_action( 'media_library.list_media' )['items'], 'id' ) );

		$ad = array(
			'campaign_id'   => $campaign['id'],
			'creative_type' => 'native',
			'headline'      => 'Everything for half the price',
			'target_url'    => 'https://example.com/shop',
		);
		self::assertArrayHasKey( 'media_id', $this->run_refused( 'advertising.submit_creative', array( 'media_id' => $foreign ) + $ad )->details['field_errors'] );
		self::assertSame( 'not_found', $this->run_refused( 'advertising.submit_creative', array( 'campaign_id' => $other['id'] ) + $ad )->error_code );
		self::assertSame( 'waiting', $this->run_action( 'advertising.submit_creative', array( 'media_id' => $own ) + $ad )['review_status'] );
	}

	public function test_the_reader_of_google_must_not_be_kept_away(): void {
		self::assertSame( array(), GoogleAds::find_problems( "User-agent: *\nDisallow: /\n" ) );
		self::assertSame( array(), GoogleAds::find_problems( "User-agent: Mediapartners-Google\nDisallow:\n\nUser-agent: GPTBot\nDisallow: /\n" ) );
		self::assertCount( 1, GoogleAds::find_problems( "User-agent: GPTBot\nUser-agent: Mediapartners-Google # ads\nDisallow: /\n" ) );
	}

	public function test_a_network_adds_its_line_to_ads_txt(): void {
		$connect = fn( string $account ): array => array(
			'network' => 'google_adsense',
			'account' => $account,
		);
		self::assertSame( 'invalid_input', $this->run_refused( 'advertising.update_ad_network', $connect( '<script>' ) )->error_code );
		$facts   = $this->run_action( 'advertising.update_ad_network', $connect( 'pub-1234567890123456' ) );
		self::assertSame( 'google.com, pub-1234567890123456, DIRECT, f08c47fec0942fa0', $facts['ads_txt']['text'] );
		$facts = $this->run_action( 'advertising.update_ads_txt', array( 'text' => "example.com, 12, RESELLER\n# ours" ) );
		self::assertStringEndsWith( "example.com, 12, RESELLER\n# ours", $facts['ads_txt']['text'] );
		self::assertSame( 'invalid_input', $this->run_refused( 'advertising.update_ads_txt', array( 'text' => 'nonsense' ) )->error_code );
	}

	public function test_a_political_ad_says_who_paid(): void {
		$campaign = $this->add_campaign( $this->add_advertiser( array( 'category' => 'politics' ) )['id'] );
		$ad       = array(
			'campaign_id'   => $campaign['id'],
			'creative_type' => 'text',
			'headline'      => 'Vote for us',
			'target_url'    => 'https://example.com',
		);
		self::assertSame( 'invalid_input', $this->run_refused( 'advertising.submit_creative', $ad )->error_code );
		self::assertSame( 'waiting', $this->run_action( 'advertising.submit_creative', $ad + array( 'paid_by' => 'The party' ) )['review_status'] );
	}
	public function test_a_new_invoice_leaves_by_itself_only_when_wanted(): void {
		$advertiser = $this->add_advertiser();
		$issue      = fn(): array => $this->run_action(
			'advertising.issue_invoice',
			array(
				'order_id' => $this->run_action(
					'advertising.create_ad_order',
					array(
						'advertiser_id' => $advertiser['id'],
						'is_confirmed'  => true,
						'lines'         => array(
							array(
								'line_type'   => 'other',
								'label'       => 'Printed ad',
								'quantity'    => 1,
								'unit_amount' => 50000,
							),
						),
					)
				)['id'],
			)
		);
		update_option( 'pressylo_advertising_settings', array( 'is_active' => true ) );
		self::assertSame( '', (string) $issue()['sent_at'] );
		update_option(
			'pressylo_advertising_settings',
			array(
				'is_active'      => true,
				'sends_invoices' => true,
			)
		);
		$invoice = $issue();
		self::assertNotEmpty( $invoice['sent_at'] );
		$this->run_jobs();
		self::assertCount( 1, $this->emails );
		self::assertStringContainsString( $invoice['invoice_number'], $this->emails[0]['subject'] );
	}
}
