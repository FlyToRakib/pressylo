<?php
/**
 * The module for newsletters.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Newsletters;

use Pressylo\Core\Container;
use Pressylo\Core\Module;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\Permission;
use Pressylo\Extension\PublicEvent;
use Pressylo\Extension\RecordType;
use Pressylo\Extension\RecurringTask;
use Pressylo\Extension\RetentionRule;
use Pressylo\Modules\Analytics\CampaignVisits;
use Pressylo\Platform\Data\Migration;
use Pressylo\Platform\Setup\NextSteps;
use Pressylo\Theme\PublicPage;
use WP_User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Several newsletters, by hand or by a plan, with confirmation by email.
 */
final class NewslettersModule extends Module {

	/**
	 * Name in code.
	 */
	public function get_key(): string {
		return 'newsletters';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Newsletters', 'pressylo' );
	}

	/**
	 * What it is good for.
	 */
	public function get_description(): string {
		return __( 'Readers get your best articles by email. Issues are made by hand, or by a plan.', 'pressylo' );
	}

	/**
	 * Modules it cannot work without.
	 *
	 * @return string[]
	 */
	public function get_required_modules(): array {
		return array( 'articles' );
	}

	/**
	 * Off until the owner wants it.
	 */
	public function is_enabled_at_first(): bool {
		return false;
	}

	/**
	 * Its tables.
	 *
	 * @return Migration[]
	 */
	public function get_migrations(): array {
		return array(
			new Migration(
				'newsletters_0001',
				array(
					'newsletters'       => NewsletterRepository::get_table_definition(),
					'newsletter_issues' => NewsletterIssueRepository::get_table_definition(),
				) + SubscriberRepository::get_table_definitions()
			),
		);
	}

	/**
	 * Its own pages.
	 *
	 * @return list<class-string<PublicPage>>
	 */
	public function get_public_pages(): array {
		return array( NewslettersPage::class );
	}

	/**
	 * Connects it with WordPress.
	 *
	 * @param Container $container Services.
	 */
	public function start( Container $container ): void {
		add_filter(
			'pressylo_email_samples',
			static fn( array $samples ): array => $samples + array(
				'newsletters.confirm_subscription' => array(
					'label'   => __( 'New subscriber of a newsletter', 'pressylo' ),
					'message' => $container->get( Subscribers::class )->write_question( '', __( 'News of the day', 'pressylo' ), home_url( '/' ) ),
				),
			)
		);
		add_filter( 'pressylo_next_steps', static fn( array $steps ): array => array( ...$steps, NextSteps::describe( 'newsletter', __( 'Start a newsletter', 'pressylo' ), 'newsletters', array() !== $container->get( NewsletterRepository::class )->find_all() ) ) );
		add_action( 'rest_api_init', static fn() => $container->get( NewsletterRoutes::class )->register() );
		add_action( 'template_redirect', static fn() => $container->get( NewslettersPage::class )->show_issue(), 20 );
		add_action( 'pressylo_newsletter_panel', static fn() => $container->get( NewslettersPage::class )->print_panel() );
		add_action( 'pressylo_newsletter_form', static fn( mixed $args = array() ) => $container->get( NewslettersPage::class )->print_form( (int) ( is_array( $args ) ? $args['newsletter_id'] ?? 0 : 0 ) ) );
		add_action( 'pressylo_reader_messages_panel', static fn( WP_User $user ) => $container->get( NewslettersPage::class )->print_choice( $user ) );
		add_action(
			'pressylo_visits_counted',
			static function ( array $visits ) use ( $container ): void {
				foreach ( CampaignVisits::count( $visits, NewsletterIssues::CAMPAIGN ) as $id => $count ) {
					$container->get( NewsletterIssueRepository::class )->add( $id, 'click_count', $count );
				}
			}
		);
		add_action(
			'deleted_user',
			static function ( int $id, ?int $reassign, WP_User $user ) use ( $container ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- WordPress decides their order.
				$people = $container->get( SubscriberRepository::class );
				$person = $people->find_by_email( $user->user_email );
				if ( $person ) {
					$people->forget( $person['id'] );
				}
			},
			10,
			3
		);
		add_filter(
			'pressylo_extra_ad_slots',
			static fn( array $slots ): array => $slots + array(
				'newsletter_inline' => array(
					'label'     => __( 'In the newsletter', 'pressylo' ),
					'sizes'     => array_fill_keys( array( 'phone', 'tablet', 'desktop' ), array( '600x200', '600x150', '300x250' ) ),
					'largest'   => array_fill_keys( array( 'phone', 'tablet', 'desktop' ), '600x300' ),
					'is_active' => true,
				),
			)
		);
		$container->get( SubscriberPrivacy::class )->start();
	}

	/**
	 * Adds the parts of this module.
	 *
	 * @param ExtensionRegistries $registries All lists.
	 * @param Container           $container  Services.
	 */
	public function register( ExtensionRegistries $registries, Container $container ): void {
		$registries->permissions->add(
			new Permission( 'manage_newsletters', __( 'Make newsletters', 'pressylo' ), 'newsletters' ),
			new Permission( 'send_newsletters', __( 'Send newsletters', 'pressylo' ), 'newsletters' ),
			new Permission( 'view_subscribers', __( 'See subscribers', 'pressylo' ), 'newsletters' )
		);
		$registries->record_types->add(
			new RecordType( 'newsletter', __( 'Newsletters', 'pressylo' ), 'newsletters', 'manage_newsletters' ),
			new RecordType( 'newsletter_issue', __( 'Issues of newsletters', 'pressylo' ), 'newsletters', 'manage_newsletters' )
		);
		$registries->background_jobs->add( $container->get( SendNewslettersJob::class ) );
		$registries->recurring_tasks->add( new RecurringTask( 'newsletters.run_minute', __( 'Make and send newsletters in time', 'pressylo' ), 'newsletters', 'minute', static fn() => $container->get( NewsletterClock::class )->run_minute() ) );
		$registries->retention_rules->add(
			new RetentionRule(
				'newsletters.unconfirmed',
				__( 'Newsletter sign-ups that nobody confirmed', 'pressylo' ),
				'newsletters',
				Subscribers::UNCONFIRMED_DAYS,
				static fn( string $before ): int => $container->get( SubscriberRepository::class )->count_unconfirmed( $before ),
				static fn( string $before, int $most ): int => $container->get( SubscriberRepository::class )->delete_unconfirmed( $before, $most )
			)
		);
		$registries->public_events->add(
			new PublicEvent( 'newsletter_sent', __( 'A newsletter was sent', 'pressylo' ), 'newsletters' ),
			new PublicEvent( 'subscriber_confirmed', __( 'Somebody signed up for a newsletter', 'pressylo' ), 'newsletters' )
		);
		$registries->automation_steps->add( $container->get( SendNewsletterStep::class ) );
		$registries->notification_types->add( $container->get( IssueWaits::class ), $container->get( IssueSent::class ) );
		$registries->email_texts->add( ...Subscribers::get_texts() );
		$registries->actions->add_classes(
			$container,
			ListNewsletters::class,
			CreateNewsletter::class,
			UpdateNewsletter::class,
			DeleteNewsletter::class,
			ListNewsletterIssues::class,
			GetNewsletterIssue::class,
			GetIssueReport::class,
			CreateNewsletterIssue::class,
			UpdateNewsletterIssue::class,
			DeleteNewsletterIssue::class,
			SendTestIssue::class,
			SendNewsletterIssue::class,
			StopNewsletterIssue::class,
			ListSubscribers::class,
			ExportSubscribers::class,
			ImportSubscribers::class,
			DeleteSubscriber::class,
			SubscribeToNewsletter::class,
			ConfirmSubscription::class,
			EndSubscription::class,
			UpdateOwnSubscriptions::class
		);
	}
}
