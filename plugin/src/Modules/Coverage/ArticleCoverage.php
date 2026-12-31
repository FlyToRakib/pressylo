<?php
/**
 * Special coverage, seen from an article.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Coverage;

use Pressylo\Modules\Articles\Articles;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\RecordChange;
use Pressylo\Platform\Cache\PreparedLists;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * In which packages it stands.
 */
final class ArticleCoverage {

	public const MOST_PACKAGES = 20;

	/**
	 * What is needed.
	 *
	 * @param CoveragePackages          $coverage The work with a package.
	 * @param CoveragePackageRepository $packages The packages.
	 * @param CoverageArticleRepository $articles Their articles.
	 * @param PreparedLists             $lists    What readers get.
	 * @param Articles                  $all      Who may know an article.
	 */
	public function __construct(
		private readonly CoveragePackages $coverage,
		private readonly CoveragePackageRepository $packages,
		private readonly CoverageArticleRepository $articles,
		private readonly PreparedLists $lists,
		private readonly Articles $all,
	) {
	}

	/**
	 * Schema of describe().
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		return array(
			'packages' => InputFields::describe_list(
				array(
					'id'     => array( 'type' => 'integer' ),
					'title'  => array( 'type' => 'string' ),
					'status' => InputFields::choice( array_column( CoverageStatus::cases(), 'value' ) ),
				)
			),
		);
	}

	/**
	 * Its packages.
	 *
	 * @param int   $article_id The article.
	 * @param Actor $actor      Who is asking.
	 * @return array{packages: list<array{id: int, title: string, status: string}>}
	 * @throws ActionException When this person may not know the article.
	 */
	public function describe( int $article_id, Actor $actor ): array {
		if ( 'post' !== get_post_type( $article_id ) || ! $this->all->may_know( $article_id, $actor ) ) {
			throw ActionException::not_found();
		}
		$packages = array();
		foreach ( $this->articles->find_packages( $article_id ) as $id ) {
			$row        = $this->coverage->find( $id );
			$packages[] = array(
				'id'     => $row['id'],
				'title'  => $row['title'],
				'status' => $row['status'],
			);
		}
		return array( 'packages' => $packages );
	}

	/**
	 * Puts it into these packages and takes it out of all others.
	 *
	 * @param int           $article_id  The article.
	 * @param list<int>     $package_ids The packages.
	 * @param ActionContext $context     Who wants it.
	 * @throws ActionException When a package is full.
	 */
	public function save( int $article_id, array $package_ids, ActionContext $context ): void {
		$old     = array_column( $this->describe( $article_id, $context->actor )['packages'], 'id' );
		$new     = array_values( array_unique( $package_ids ) );
		$changed = array( ...array_diff( $old, $new ), ...array_diff( $new, $old ) );
		foreach ( $changed as $id ) {
			$row    = $this->coverage->find( $id );
			$before = $this->articles->find_articles( $id );
			$after  = in_array( $id, $new, true ) ? array( $article_id, ...$before ) : array_values( array_diff( $before, array( $article_id ) ) );
			if ( count( $after ) > CoveragePackages::MOST_ARTICLES ) {
				/* translators: %s: name of a special coverage. */
				throw ActionException::invalid_input( array( 'coverage_ids' => esc_html( sprintf( __( 'No more articles fit into "%s".', 'pressylo' ), $row['title'] ) ) ) );
			}
			// A new version tells whoever is working on the package.
			$this->packages->update( $id, array(), $row['lock_version'] );
			$this->coverage->save_articles( $id, $after, $context->actor );
			$context->record_change( RecordChange::create( 'coverage_package', $id, $row['title'], array( 'article_ids' => $before ), array( 'article_ids' => $after ) ) );
			$context->raise_event(
				'coverage_updated',
				array(
					'coverage_id' => $id,
					'url'         => $this->coverage->get_public_url( $row ),
				)
			);
		}
		if ( $changed ) {
			$this->lists->mark_as_old();
		}
	}
}
