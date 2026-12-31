<?php
/**
 * Shows one special coverage.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Coverage;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * With its articles in their order.
 */
final class GetCoveragePackage extends Action {

	/**
	 * What is needed.
	 *
	 * @param CoveragePackages $coverage The work.
	 */
	public function __construct( private readonly CoveragePackages $coverage ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'coverage.get_coverage_package',
			__( 'Show one special coverage', 'pressylo' ),
			__( 'Shows a package of special coverage with its articles.', 'pressylo' ),
			ActionEffect::Read,
			'manage_coverage',
			InputFields::describe( array( 'coverage_id' => InputFields::id() ) ),
			InputFields::describe( CoveragePackages::get_fields() )
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When it does not exist.
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Everybody with the permission sees the same.
		return $this->coverage->describe( $this->coverage->find( $input['coverage_id'] ), $context->actor );
	}
}
