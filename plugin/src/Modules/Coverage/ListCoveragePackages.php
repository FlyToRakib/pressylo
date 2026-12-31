<?php
/**
 * Shows all special coverage.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Coverage;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Data\ListQuery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Without the articles.
 */
final class ListCoveragePackages extends Action {

	/**
	 * What is needed.
	 *
	 * @param CoveragePackages          $coverage The work.
	 * @param CoveragePackageRepository $packages The packages.
	 * @param CoverageArticleRepository $articles Counts them.
	 */
	public function __construct(
		private readonly CoveragePackages $coverage,
		private readonly CoveragePackageRepository $packages,
		private readonly CoverageArticleRepository $articles,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'coverage.list_coverage_packages',
			__( 'Show special coverage', 'pressylo' ),
			__( 'Lists packages of special coverage.', 'pressylo' ),
			ActionEffect::Read,
			'manage_coverage',
			InputFields::describe(
				ListQuery::get_schema_fields(
					array(
						'status' => InputFields::choice( array_column( CoverageStatus::cases(), 'value' ) ),
						'search' => InputFields::text( 100 ),
					)
				),
				array()
			),
			InputFields::describe_page( array_diff_key( CoveragePackages::get_fields(), array( 'articles' => true ) ) )
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array {
		$page   = $this->packages->list( $context->scope, ListQuery::from_input( $input ) );
		$counts = $this->articles->count_in( array_column( $page->rows, 'id' ) );
		return $page->to_output( fn( array $row ): array => $this->coverage->describe_for_list( $row, $counts[ $row['id'] ] ?? 0, $context->actor ) );
	}
}
