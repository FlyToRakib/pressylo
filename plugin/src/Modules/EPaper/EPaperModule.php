<?php
/**
 * E-paper.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\EPaper;

use Pressylo\Core\Container;
use Pressylo\Core\Module;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\Permission;
use Pressylo\Platform\Data\Migration;
use Pressylo\Theme\PublicPage;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The printed newspaper, page by page on the website.
 */
final class EPaperModule extends Module {

	/**
	 * Name in code.
	 */
	public function get_key(): string {
		return 'epaper';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'E-paper', 'pressylo' );
	}

	/**
	 * What it is good for.
	 */
	public function get_description(): string {
		return __( 'Show the printed newspaper page by page, with an archive.', 'pressylo' );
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
		return array( 'media_library' );
	}

	/**
	 * Its tables.
	 *
	 * @return Migration[]
	 */
	public function get_migrations(): array {
		return array(
			new Migration(
				'epaper_0001',
				array(
					'epaper_editions' => EpaperEditionRepository::get_table_definition(),
					'epaper_pages'    => EpaperPageRepository::get_table_definition(),
				)
			),
		);
	}

	/**
	 * Its own pages.
	 *
	 * @return list<class-string<PublicPage>>
	 */
	public function get_public_pages(): array {
		return array( EpaperPage::class );
	}

	/**
	 * Connects it with WordPress.
	 *
	 * @param Container $container Services.
	 */
	public function start( Container $container ): void {
		add_filter( 'pressylo_sitemaps', static fn( array $lists ): array => $lists + array( 'epaper' => static fn(): array => $container->get( PublicEpaper::class )->list_addresses() ) );
		add_action(
			'delete_attachment',
			static function ( int $id ) use ( $container ): void {
				$container->get( EpaperEditionRepository::class )->forget_file( $id );
				$container->get( EpaperPageRepository::class )->forget_image( $id );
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
		$registries->permissions->add( new Permission( 'manage_epaper', __( 'Manage the e-paper', 'pressylo' ), 'epaper' ) );
		$registries->background_jobs->add( $container->get( ReadPdfJob::class ) );
		$registries->actions->add_classes(
			$container,
			ListEpaperEditions::class,
			GetEpaperEdition::class,
			CreateEpaperEdition::class,
			UpdateEpaperEdition::class,
			PublishEpaperEdition::class,
			UnpublishEpaperEdition::class,
			DeleteEpaperEdition::class
		);
	}
}
