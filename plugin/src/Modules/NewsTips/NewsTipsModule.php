<?php
/**
 * The module for news tips.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\NewsTips;

use Pressylo\Core\Container;
use Pressylo\Core\Module;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\Permission;
use Pressylo\Extension\RetentionRule;
use Pressylo\Platform\Data\Migration;
use Pressylo\Platform\Privacy\PersonalData;
use Pressylo\Theme\PublicPage;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Off until the owner wants it.
 */
final class NewsTipsModule extends Module {

	/**
	 * Name in code.
	 */
	public function get_key(): string {
		return 'news_tips';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'News tips', 'pressylo' );
	}

	/**
	 * What it is good for.
	 */
	public function get_description(): string {
		return __( 'A protected form for people who know something. Only a few people here can read it.', 'pressylo' );
	}

	/**
	 * Off at first.
	 */
	public function is_enabled_at_first(): bool {
		return false;
	}

	/**
	 * Modules it cannot work without.
	 *
	 * @return string[]
	 */
	public function get_required_modules(): array {
		return array( 'assignments' );
	}

	/**
	 * Its tables.
	 *
	 * @return Migration[]
	 */
	public function get_migrations(): array {
		return array( new Migration( 'news_tips_0001', array( 'news_tips' => NewsTipRepository::get_table_definition() ) ) );
	}

	/**
	 * Its own page.
	 *
	 * @return list<class-string<PublicPage>>
	 */
	public function get_public_pages(): array {
		return array( NewsTipsPage::class );
	}

	/**
	 * Connects it with WordPress.
	 *
	 * @param Container $container Services.
	 */
	public function start( Container $container ): void {
		add_action( 'pressylo_tips_panel', static fn() => $container->get( NewsTipsPage::class )->print_panel() );
		PersonalData::register(
			'pressylo-news-tips',
			static fn(): string => __( 'News tips', 'pressylo' ),
			static fn( string $email ): array => $container->get( NewsTips::class )->find_personal_data( $email ),
			static function ( int $id ) use ( $container ): void {
				$tips = $container->get( NewsTips::class );
				$tips->delete( $tips->find( $id ) );
			}
		);
		add_filter( 'pressylo_may_count_visit', static fn( mixed $may_count ): bool => true === $may_count && ! $container->get( NewsTipsPage::class )->is_open() );
	}

	/**
	 * Adds the parts of this module.
	 *
	 * @param ExtensionRegistries $registries All lists.
	 * @param Container           $container  Services.
	 */
	public function register( ExtensionRegistries $registries, Container $container ): void {
		$registries->permissions->add( new Permission( 'view_news_tips', __( 'See confidential news tips', 'pressylo' ), 'news_tips' ) );
		$registries->notification_types->add( $container->get( NewsTipArrived::class ) );
		$registries->retention_rules->add(
			new RetentionRule(
				'news_tips.tips',
				__( 'News tips', 'pressylo' ),
				'news_tips',
				180,
				static fn( string $before ): int => $container->get( NewsTipRepository::class )->count_older( $before ),
				static fn( string $before, int $most ): int => $container->get( NewsTips::class )->delete_older( $before, $most )
			)
		);
		$registries->actions->add_classes(
			$container,
			ListNewsTips::class,
			GetNewsTip::class,
			GetNewsTipFile::class,
			AssignNewsTip::class,
			TurnTipIntoAssignment::class,
			DeleteNewsTip::class,
			SubmitNewsTip::class
		);
	}
}
