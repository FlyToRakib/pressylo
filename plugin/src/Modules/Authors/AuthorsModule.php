<?php
/**
 * Authors and bylines.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Authors;

use Pressylo\Core\Container;
use Pressylo\Core\Module;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\Permission;
use Pressylo\Platform\Data\Migration;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Always on.
 */
final class AuthorsModule extends Module {

	/**
	 * Its name.
	 */
	public function get_key(): string {
		return 'authors';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Authors', 'pressylo' );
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
				'authors_0001',
				array(
					'author_profiles' => AuthorProfileRepository::get_table_definition(),
					'article_bylines' => ArticleBylineRepository::get_table_definition(),
				)
			),
			// The desk came later.
			new Migration( 'authors_0002', array( 'author_profiles' => AuthorProfileRepository::get_table_definition() ) ),
		);
	}

	/**
	 * Listens for deleted accounts.
	 *
	 * @param Container $container Services.
	 */
	public function start( Container $container ): void {
		add_action( 'deleted_user', static fn( int $user_id ) => $container->get( AuthorProfileRepository::class )->forget_user( $user_id ) );
	}

	/**
	 * Adds the parts of this module.
	 *
	 * @param ExtensionRegistries $registries All lists.
	 * @param Container           $container  Services.
	 */
	public function register( ExtensionRegistries $registries, Container $container ): void {
		$registries->permissions->add( new Permission( 'manage_authors', __( 'Manage authors', 'pressylo' ), 'authors', true ) );
		$registries->actions->add_classes(
			$container,
			ListAuthorProfiles::class,
			GetAuthorProfile::class,
			CreateAuthorProfile::class,
			UpdateAuthorProfile::class,
			MergeAuthorProfiles::class,
			GetOldAuthors::class,
			TakeOverOldAuthors::class
		);
		$registries->background_jobs->add( $container->get( TakeOverOldAuthorsJob::class ) );
	}
}
