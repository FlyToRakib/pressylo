<?php
/**
 * Advertising.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

use Closure;
use Pressylo\Core\Container;
use Pressylo\Core\Module;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\HealthCheck;
use Pressylo\Extension\Permission;
use Pressylo\Extension\PublicEvent;
use Pressylo\Extension\RecordType;
use Pressylo\Extension\RecurringTask;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Cache\PreparedLists;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Data\Migration;
use Pressylo\Platform\Data\Repository;
use Pressylo\Platform\Newsroom\ListSearch;
use Pressylo\Platform\PageCache\ChangedPages;
use Pressylo\Platform\PageCache\PageCacheCleaner;
use Pressylo\Platform\Setup\NextSteps;
use WP;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * From the order over the ad to the invoice.
 */
final class AdvertisingModule extends Module {

	/**
	 * Name in code.
	 */
	public function get_key(): string {
		return 'advertising';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Advertising', 'pressylo' );
	}

	/**
	 * What it is good for.
	 */
	public function get_description(): string {
		return __( 'Sell places on the website, show ads, and write invoices.', 'pressylo' );
	}

	/**
	 * Modules it cannot work without.
	 *
	 * @return string[]
	 */
	public function get_required_modules(): array {
		return array( 'analytics', 'articles', 'front_page', 'media_library' );
	}

	/**
	 * Its tables.
	 *
	 * @return Migration[]
	 */
	public function get_migrations(): array {
		return array(
			new Migration(
				'advertising_0001',
				array(
					'advertisers'       => AdvertiserRepository::get_table_definition(),
					'ad_slots'          => AdSlotRepository::get_table_definition(),
					'ad_campaigns'      => CampaignRepository::get_table_definition(),
					'ad_campaign_slots' => CampaignSlotRepository::get_table_definition(),
					'ad_creatives'      => CreativeRepository::get_table_definition(),
					'ad_daily_stats'    => AdStatRepository::get_table_definition(),
					'ad_orders'         => AdOrderRepository::get_table_definition(),
					'ad_order_lines'    => AdOrderLineRepository::get_table_definition(),
					'ad_invoices'       => AdInvoiceRepository::get_table_definition(),
					'ad_payments'       => AdPaymentRepository::get_table_definition(),
				)
			),
		);
	}

	/**
	 * Connects it with WordPress.
	 *
	 * @param Container $container Services.
	 */
	public function start( Container $container ): void {
		add_filter( 'pressylo_next_steps', static fn( array $steps ): array => array( ...$steps, NextSteps::describe( 'ads', __( 'Show the first ad, or connect Google AdSense', 'pressylo' ), 'ads', $container->get( AdNetworks::class )->has_account() || $container->get( CampaignRepository::class )->has_any() ) ) );
		add_filter(
			'pressylo_email_samples',
			static fn( array $samples ): array => $samples + array(
				'invoice' => array(
					'label'   => __( 'Invoice', 'pressylo' ),
					'message' => $container->get( InvoiceEmail::class )->get_sample(),
				),
			)
		);
		add_action(
			'pressylo_ad_slot',
			static function ( mixed $slot ) use ( $container ): void {
				echo $container->get( AdSlotView::class )->render( (string) $slot ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is made.
			}
		);
		add_action( 'wp_enqueue_scripts', static fn() => $container->get( AdSlotView::class )->enqueue() );
		// Before the blocks are printed, after them, and after our own notices.
		add_filter( 'the_content', static fn( mixed $content ): string => $container->get( InlineAds::class )->mark( (string) $content ), 8 );
		add_filter( 'the_content', static fn( mixed $content ): string => $container->get( InlineAds::class )->fill( (string) $content ), 99 );
		add_filter( 'the_content', static fn( mixed $content ): string => $container->get( InlineAds::class )->add_end( (string) $content ), 120 );
		add_action( 'parse_request', static fn( WP $request ) => $container->get( AdsTxt::class )->answer( $request ) );
		add_action( 'pressylo_visits_counted', static fn( array $visits ) => $container->get( AdCounter::class )->count( array_values( $visits ) ) );
		add_filter( 'pressylo_ad_slot_key', static fn( mixed $key, int $id ): string => $container->get( AdSlots::class )->find_key( $id ), 10, 2 ); // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- The first one is empty.
		add_filter( 'pressylo_newsletter_ad', static fn( mixed $ad ): array => is_array( $ad ) && $ad ? $ad : $container->get( NewsletterAds::class )->choose() );
		add_action( 'pressylo_newsletter_sent', static fn( array $issue ) => $container->get( NewsletterAds::class )->count_sent( $issue ) );
		add_action( 'rest_api_init', static fn() => $container->get( NewsletterAds::class )->register() );
		add_filter( 'pressylo_privacy_lines', static fn( array $lines ): array => array_filter( array( GoogleAds::ADSENSE, GoogleAds::AD_MANAGER ), static fn( string $network ): bool => '' !== $container->get( AdNetworks::class )->get_account( $network ) ) ? array( ...$lines, GoogleAds::get_privacy_text() ) : $lines );
		add_filter( 'pressylo_media_replace_problem', static fn( mixed $reason, int $id ): string => '' === $reason && $container->get( CreativeRepository::class )->uses_media( $id ) ? __( 'This file is used in an ad. Please change the picture there, so that somebody approves it.', 'pressylo' ) : (string) $reason, 10, 2 );
		add_filter( 'pressylo_media_delete_problem', static fn( mixed $reason, int $id ): string => '' === $reason && $container->get( CreativeRepository::class )->uses_media( $id ) ? __( 'This file is used in an ad, so it cannot be deleted.', 'pressylo' ) : (string) $reason, 10, 2 );
		add_filter( 'pressylo_public_article', static fn( array $article ): array => self::add_sponsor( $container, $article ) );
		foreach ( array( 'pressylo_campaign_started', 'pressylo_campaign_updated', 'pressylo_creative_decided', 'pressylo_ad_slot_updated', 'pressylo_ad_network_updated', 'update_option_pressylo_' . AdSettings::SECTION . '_settings' ) as $event ) {
			add_action( $event, static fn() => self::show_changes( $container ) );
		}
		foreach ( array( 'pressylo_campaign_paused', 'pressylo_campaign_ended' ) as $event ) {
			add_action( $event, static fn() => self::stop_ads( $container ) );
		}
	}

	/**
	 * Name of the company above a paid article.
	 *
	 * @param Container            $container Services.
	 * @param array<string, mixed> $article   What themes know.
	 * @return array<string, mixed>
	 */
	private static function add_sponsor( Container $container, array $article ): array {
		$id   = empty( $article['is_sponsored'] ) ? 0 : (int) ( $article['sponsor_id'] ?? 0 );
		$name = $id ? $container->get( Advertisers::class )->get_names( array( $id ) )[ $id ] ?? '' : '';
		unset( $article['sponsor_id'] );
		return array( 'sponsor' => '' === $name ? array() : array( 'name' => $name ) ) + $article;
	}

	/**
	 * Pages must be made again, because other ads belong into them.
	 *
	 * @param Container $container Services.
	 */
	private static function show_changes( Container $container ): void {
		$container->get( PreparedLists::class )->mark_as_old();
		$container->get( Database::class )->after_commit(
			static function () use ( $container ): void {
				// Now, so that no page is made with the old list.
				$container->get( AdCatalog::class )->get();
				$container->get( AdStopList::class )->write();
				$container->get( PageCacheCleaner::class )->clear( new ChangedPages( is_all: true ) );
			}
		);
	}

	/**
	 * Browsers read the list of stopped campaigns, so pages in a cache can stay.
	 *
	 * @param Container $container Services.
	 */
	private static function stop_ads( Container $container ): void {
		$stops = $container->get( AdStopList::class );
		$stops->write();
		$container->get( PreparedLists::class )->mark_as_old();
		if ( '' === $stops->get_url() ) {
			$container->get( PageCacheCleaner::class )->clear( new ChangedPages( is_all: true ) );
		}
	}

	/**
	 * Adds the parts of this module.
	 *
	 * @param ExtensionRegistries $registries All lists.
	 * @param Container           $container  Services.
	 */
	public function register( ExtensionRegistries $registries, Container $container ): void {
		$registries->permissions->add(
			new Permission( 'view_own_campaigns', __( 'See campaigns, orders and invoices', 'pressylo' ), 'advertising' ),
			new Permission( 'manage_own_orders', __( 'Manage advertisers, orders and drafts of campaigns', 'pressylo' ), 'advertising' ),
			new Permission( 'manage_campaigns', __( 'Start and stop campaigns', 'pressylo' ), 'advertising' ),
			new Permission( 'approve_creatives', __( 'Approve ads', 'pressylo' ), 'advertising' ),
			new Permission( 'manage_advertisers', __( 'Manage all advertisers', 'pressylo' ), 'advertising' ),
			new Permission( 'manage_ad_slots', __( 'Manage places and rules for ads', 'pressylo' ), 'advertising', true ),
			new Permission( 'manage_ad_networks', __( 'Connect ad networks', 'pressylo' ), 'advertising', true ),
			new Permission( 'manage_ad_money', __( 'Write invoices and record payments', 'pressylo' ), 'advertising' ),
			new Permission( 'view_ad_reports', __( 'See income from ads', 'pressylo' ), 'advertising' )
		);
		$registries->record_types->add(
			new RecordType( 'advertiser', __( 'Advertisers', 'pressylo' ), 'advertising', 'view_own_campaigns', self::find_owners( static fn(): Repository => $container->get( AdvertiserRepository::class ), 'id' ) ),
			new RecordType( 'ad_campaign', __( 'Campaigns', 'pressylo' ), 'advertising', 'view_own_campaigns', self::find_owners( static fn(): Repository => $container->get( CampaignRepository::class ), 'advertiser_id' ) ),
			new RecordType( 'ad_creative', __( 'Ads', 'pressylo' ), 'advertising', 'view_own_campaigns', self::find_owners( static fn(): Repository => $container->get( CreativeRepository::class ), 'advertiser_id' ) ),
			new RecordType( 'ad_order', __( 'Orders', 'pressylo' ), 'advertising', 'view_own_campaigns', self::find_owners( static fn(): Repository => $container->get( AdOrderRepository::class ), 'advertiser_id' ) ),
			new RecordType( 'ad_invoice', __( 'Invoices', 'pressylo' ), 'advertising', 'view_own_campaigns', self::find_owners( static fn(): Repository => $container->get( AdInvoiceRepository::class ), 'advertiser_id' ) )
		);
		$registries->settings_sections->add( AdSettings::describe_section() );
		$registries->recurring_tasks->add(
			new RecurringTask( 'advertising.end_campaigns', __( 'End campaigns in time', 'pressylo' ), 'advertising', 'minute', static fn() => $container->get( AdClock::class )->run_minute() ),
			new RecurringTask( 'advertising.compare_with_plan', __( 'Compare campaigns with their plan', 'pressylo' ), 'advertising', 'hour', static fn() => $container->get( AdClock::class )->run_hour() ),
			new RecurringTask( 'advertising.send_reports', __( 'Send reports about ads', 'pressylo' ), 'advertising', 'day', static fn() => $container->get( AdClock::class )->run_day() ),
			new RecurringTask( 'advertising.check_links', __( 'Check pages behind ads', 'pressylo' ), 'advertising', 'day', static fn() => $container->get( AdLinkCheck::class )->run() )
		);
		$registries->health_checks->add( new HealthCheck( 'advertising.ads_txt', __( 'File for ad networks', 'pressylo' ), 'advertising', static fn(): array => $container->get( AdsTxt::class )->find_problems() ) );
		$registries->health_checks->add( new HealthCheck( 'advertising.google_reader', __( 'Google can read pages with ads', 'pressylo' ), 'advertising', static fn(): array => '' === $container->get( AdNetworks::class )->get_account( GoogleAds::ADSENSE ) ? array() : GoogleAds::find_problems( GoogleAds::read_robots() ) ) );
		$registries->inbox_sources->add( $container->get( CreativeInbox::class ) );
		$registries->notification_types->add(
			$container->get( CreativeWaits::class ),
			$container->get( CreativeDecided::class ),
			$container->get( CampaignStarted::class ),
			$container->get( CampaignEnded::class ),
			$container->get( CampaignEndsSoon::class ),
			$container->get( CampaignBehindPlan::class ),
			$container->get( InvoiceOverdue::class )
		);
		$registries->public_events->add(
			new PublicEvent( 'campaign_started', __( 'A campaign has begun', 'pressylo' ), 'advertising' ),
			new PublicEvent( 'campaign_ended', __( 'A campaign has ended', 'pressylo' ), 'advertising' ),
			new PublicEvent( 'invoice_issued', __( 'An invoice was issued', 'pressylo' ), 'advertising' )
		);
		$registries->search_providers->add(
			new ListSearch(
				$container,
				'campaign',
				__( 'Campaigns', 'pressylo' ),
				'view_own_campaigns',
				'advertising.list_campaigns',
				static fn( array $record ): array => array(
					'record_id' => $record['id'],
					'title'     => $record['name'],
					'subtitle'  => $record['advertiser_name'],
					'route'     => "/ads/campaigns/{$record['id']}",
				)
			)
		);
		$registries->email_texts->add( InvoiceEmail::get_text(), AdReports::get_text() );
		$registries->actions->add_classes(
			$container,
			ListAdvertisers::class,
			CreateAdvertiser::class,
			UpdateAdvertiser::class,
			ListSponsors::class,
			ListSponsorPages::class,
			ListAdSlots::class,
			CreateAdSlot::class,
			UpdateAdSlot::class,
			GetAdAvailability::class,
			GetRateCard::class,
			ListCampaigns::class,
			GetCampaign::class,
			CreateCampaign::class,
			UpdateCampaign::class,
			StartCampaign::class,
			PauseCampaign::class,
			EndCampaign::class,
			ListCreatives::class,
			SubmitCreative::class,
			UpdateCreative::class,
			ApproveCreative::class,
			RejectCreative::class,
			GetAdNetworks::class,
			UpdateAdNetwork::class,
			UpdateAdsTxt::class,
			ListAdOrders::class,
			GetAdOrder::class,
			CreateAdOrder::class,
			UpdateAdOrder::class,
			CancelAdOrder::class,
			ListInvoices::class,
			GetInvoice::class,
			IssueInvoice::class,
			SendInvoice::class,
			RecordAdPayment::class,
			CancelInvoice::class,
			CreditInvoice::class,
			GetAdReport::class,
			GetAdIncome::class
		);
	}

	/**
	 * Says whose a record is.
	 *
	 * @param Closure(): Repository $get_rows   The records.
	 * @param string                $advertiser Column with the company.
	 */
	private static function find_owners( Closure $get_rows, string $advertiser ): Closure {
		return static function ( int $id ) use ( $get_rows, $advertiser ): ?array {
			$row = $get_rows()->find( $id, AccessScope::everything() );
			return $row ? array(
				'own'        => $row['sales_user_id'],
				'advertiser' => $row[ $advertiser ],
			) : null;
		};
	}
}
