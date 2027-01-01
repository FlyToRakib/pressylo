<?php
/**
 * Sections, topics and desks.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Taxonomy;

use Pressylo\Core\Container;
use Pressylo\Core\Module;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\Permission;
use Pressylo\Platform\Data\Migration;
use Pressylo\Platform\Jobs\JobRunner;
use Pressylo\Platform\Newsroom\ListSearch;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * How the publication is divided. Always on.
 */
final class TaxonomyModule extends Module {

	/**
	 * Its name.
	 */
	public function get_key(): string {
		return 'taxonomy';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Sections, topics and desks', 'pressylo' );
	}

	/**
	 * It cannot be switched off.
	 */
	public function is_core(): bool {
		return true;
	}

	/**
	 * Its tables.
	 *
	 * @return Migration[]
	 */
	public function get_migrations(): array {
		return array(
			new Migration(
				'taxonomy_0001',
				array(
					'desks'        => DeskRepository::get_table_definition(),
					'desk_members' => DeskMemberRepository::get_table_definition(),
				)
			),
		);
	}

	/**
	 * Listens for deleted accounts.
	 *
	 * @param Container $container Services.
	 */
	public function start( Container $container ): void {
		$container->get( CountLargeTermsJob::class )->start( static fn(): JobRunner => $container->get( JobRunner::class ) );
		add_action(
			'deleted_user',
			static function ( int $user_id ) use ( $container ): void {
				$container->get( DeskMemberRepository::class )->forget_user( $user_id );
				$container->get( DeskRepository::class )->forget_user( $user_id );
			}
		);
	}

	/**
	 * Adds the parts of this module.
	 *
	 * @param ExtensionRegistries $registries All lists.
	 * @param Container           $container  Services.
	 */
	public function register( ExtensionRegistries $registries, Container $container ): void {
		$registries->permissions->add(
			new Permission( 'manage_sections', __( 'Manage sections', 'pressylo' ), 'taxonomy' ),
			new Permission( 'manage_topics', __( 'Manage topics', 'pressylo' ), 'taxonomy', true ),
			new Permission( 'manage_desks', __( 'Manage desks', 'pressylo' ), 'taxonomy', true ),
		);
		$registries->background_jobs->add( $container->get( RemoveTermJob::class ), $container->get( CountLargeTermsJob::class ) );
		$registries->search_providers->add(
			new ListSearch(
				$container,
				'topic',
				__( 'Topics', 'pressylo' ),
				'manage_topics',
				'taxonomy.list_topics',
				static fn( array $record ): array => array(
					'record_id' => $record['id'],
					'title'     => $record['name'],
					'subtitle'  => '',
					'route'     => '/topics?search=' . rawurlencode( $record['name'] ),
				)
			)
		);
		$registries->actions->add_classes(
			$container,
			ListSections::class,
			CreateSection::class,
			UpdateSection::class,
			DeleteSection::class,
			ListTopics::class,
			CreateTopic::class,
			UpdateTopic::class,
			MergeTopics::class,
			DeleteTopic::class,
			ListDesks::class,
			CreateDesk::class,
			UpdateDesk::class,
			DeleteDesk::class
		);
	}
}
