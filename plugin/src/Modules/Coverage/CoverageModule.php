<?php
/**
 * Special coverage.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Coverage;

use Pressylo\Core\Container;
use Pressylo\Core\Module;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\Permission;
use Pressylo\Extension\RecordType;
use Pressylo\Modules\Articles\Articles;
use Pressylo\Platform\Data\Migration;
use Pressylo\Theme\PublicPage;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Articles about one event with a page of their own.
 */
final class CoverageModule extends Module {

	/**
	 * Name in code.
	 */
	public function get_key(): string {
		return 'coverage';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Special coverage', 'pressylo' );
	}

	/**
	 * What it is good for.
	 */
	public function get_description(): string {
		return __( 'Collect all articles about an election, a budget or a tournament on one page.', 'pressylo' );
	}

	/**
	 * Modules it cannot work without.
	 *
	 * @return string[]
	 */
	public function get_required_modules(): array {
		return array( 'articles', 'front_page' );
	}

	/**
	 * Its tables.
	 *
	 * @return Migration[]
	 */
	public function get_migrations(): array {
		return array(
			new Migration(
				'coverage_0001',
				array(
					'coverage_packages' => CoveragePackageRepository::get_table_definition(),
					'coverage_articles' => CoverageArticleRepository::get_table_definition(),
				)
			),
			// The timeline came later.
			new Migration( 'coverage_0002', array( 'coverage_packages' => CoveragePackageRepository::get_table_definition() ) ),
		);
	}

	/**
	 * Its own pages.
	 *
	 * @return list<class-string<PublicPage>>
	 */
	public function get_public_pages(): array {
		return array( CoveragePage::class );
	}

	/**
	 * Connects it with WordPress.
	 *
	 * @param Container $container Services.
	 */
	public function start( Container $container ): void {
		add_filter( 'pressylo_page_zones', static fn( array $zones ): array => $container->get( PublicCoverage::class )->fill_zones( $zones ) );
		add_filter( 'pressylo_article_series', static fn( mixed $series, int $id ): ?array => $container->get( PublicCoverage::class )->find_series( $id ), 10, 2 ); // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- The first one is empty.
		add_filter( 'pressylo_sitemaps', static fn( array $lists ): array => $lists + array( 'coverage' => static fn(): array => $container->get( PublicCoverage::class )->list_addresses() ) );
		add_action( 'deleted_post', static fn( int $id ) => $container->get( CoverageArticleRepository::class )->forget_article( $id ) );
	}

	/**
	 * Adds the parts of this module.
	 *
	 * @param ExtensionRegistries $registries All lists.
	 * @param Container           $container  Services.
	 */
	public function register( ExtensionRegistries $registries, Container $container ): void {
		$registries->permissions->add( new Permission( 'manage_coverage', __( 'Manage special coverage', 'pressylo' ), 'coverage', ignores_scope: true ) );
		$registries->record_types->add( new RecordType( 'coverage_package', __( 'Special coverage', 'pressylo' ), 'coverage', 'manage_coverage' ) );
		$registries->actions->add_classes(
			$container,
			ListCoveragePackages::class,
			GetCoveragePackage::class,
			CreateCoveragePackage::class,
			UpdateCoveragePackage::class,
			PublishCoveragePackage::class,
			ArchiveCoveragePackage::class,
			GetArticleCoverage::class,
			UpdateArticleCoverage::class
		);
	}
}
