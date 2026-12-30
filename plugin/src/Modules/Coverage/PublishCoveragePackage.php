<?php
/**
 * Shows a special coverage to readers.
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
use Pressylo\Platform\Audit\AuditGroup;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * It gets a page and a place on the front page.
 */
final class PublishCoveragePackage extends Action {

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
			'coverage.publish_coverage_package',
			__( 'Publish a special coverage', 'pressylo' ),
			__( 'Shows a special coverage to readers, with a page of its own.', 'pressylo' ),
			ActionEffect::Write,
			'manage_coverage',
			InputFields::describe(
				array(
					'coverage_id' => InputFields::id(),
					'version'     => InputFields::id(),
				)
			),
			InputFields::describe( CoveragePackages::get_fields() ),
			AuditGroup::Editorial,
			needs_confirmation: true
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
	public function run( array $input, ActionContext $context ): array {
		return $this->coverage->change_status( $this->coverage->find( $input['coverage_id'] ), $input['version'], CoverageStatus::Published, $context );
	}
}
