<?php
/**
 * Classifieds and notices.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Classifieds;

use Pressylo\Core\Container;
use Pressylo\Core\Module;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\Permission;
use Pressylo\Extension\RecurringTask;
use Pressylo\Extension\RetentionRule;
use Pressylo\Platform\Data\Migration;
use Pressylo\Platform\Privacy\PersonalData;
use Pressylo\Theme\PublicPage;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Jobs, property, tenders, public notices and obituaries.
 */
final class ClassifiedsModule extends Module {

	/**
	 * Name in code.
	 */
	public function get_key(): string {
		return 'classifieds';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Classifieds', 'pressylo' );
	}

	/**
	 * What it is good for.
	 */
	public function get_description(): string {
		return __( 'Jobs, property, tenders and notices, from you and from readers.', 'pressylo' );
	}

	/**
	 * Off at first.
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
		return array( new Migration( 'classifieds_0001', array( 'classifieds' => ClassifiedRepository::get_table_definition() ) ) );
	}

	/**
	 * Its own pages.
	 *
	 * @return list<class-string<PublicPage>>
	 */
	public function get_public_pages(): array {
		return array( ClassifiedsPage::class );
	}

	/**
	 * Connects it with WordPress.
	 *
	 * @param Container $container Services.
	 */
	public function start( Container $container ): void {
		PersonalData::register(
			'pressylo-classifieds',
			static fn(): string => __( 'Classifieds', 'pressylo' ),
			static fn( string $email ): array => $container->get( Classifieds::class )->find_personal_data( $email ),
			static fn( int $id ) => $container->get( Classifieds::class )->forget( $id )
		);
		add_action( 'pressylo_classified_form', static fn() => $container->get( ClassifiedsPage::class )->print_form() );
	}

	/**
	 * Adds the parts of this module.
	 *
	 * @param ExtensionRegistries $registries All lists.
	 * @param Container           $container  Services.
	 */
	public function register( ExtensionRegistries $registries, Container $container ): void {
		$registries->permissions->add( new Permission( 'manage_classifieds', __( 'Manage classifieds', 'pressylo' ), 'classifieds' ) );
		$registries->notification_types->add( $container->get( ClassifiedWaits::class ) );
		$registries->recurring_tasks->add( new RecurringTask( 'classifieds.end_classifieds', __( 'End classifieds in time', 'pressylo' ), 'classifieds', 'day', static fn() => $container->get( Classifieds::class )->run_day() ) );
		$registries->retention_rules->add(
			new RetentionRule(
				'classifieds.ended',
				__( 'Classifieds that have ended', 'pressylo' ),
				'classifieds',
				365,
				static fn( string $before ): int => $container->get( ClassifiedRepository::class )->count_older( $before ),
				static fn( string $before, int $most ): int => $container->get( ClassifiedRepository::class )->delete_older( $before, $most )
			)
		);
		$registries->actions->add_classes(
			$container,
			ListClassifieds::class,
			CreateClassified::class,
			UpdateClassified::class,
			ApproveClassified::class,
			EndClassified::class,
			SubmitClassified::class
		);
	}
}
