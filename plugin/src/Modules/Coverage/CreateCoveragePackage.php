<?php
/**
 * Begins a special coverage.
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
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * As a draft.
 */
final class CreateCoveragePackage extends Action {

	/**
	 * What is needed.
	 *
	 * @param CoveragePackages          $coverage The work.
	 * @param CoveragePackageRepository $packages The packages.
	 */
	public function __construct(
		private readonly CoveragePackages $coverage,
		private readonly CoveragePackageRepository $packages,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'coverage.create_coverage_package',
			__( 'Begin a special coverage', 'pressylo' ),
			__( 'Makes a package for articles about one event, e.g. an election.', 'pressylo' ),
			ActionEffect::Write,
			'manage_coverage',
			InputFields::describe( CoveragePackages::get_input_fields(), array( 'title' ) ),
			InputFields::describe( CoveragePackages::get_fields() ),
			AuditGroup::Editorial
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When something is wrong.
	 */
	public function run( array $input, ActionContext $context ): array {
		$values = $this->coverage->read( $input, $context->actor );
		$id     = $this->packages->insert(
			$values + array(
				'introduction'    => '',
				'cover_id'        => 0,
				'live_article_id' => 0,
				'timeline'        => array(),
				'status'          => CoverageStatus::Draft->value,
			),
			$context->actor->user_id
		);
		$this->coverage->save_articles( $id, $input['article_ids'] ?? array(), $context->actor );
		$context->record_change( RecordChange::create( 'coverage_package', $id, $values['title'], array(), $values ) );
		return $this->coverage->describe( $this->coverage->find( $id ), $context->actor );
	}
}
