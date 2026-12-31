<?php
/**
 * Changes a special coverage.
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
use Pressylo\Platform\Cache\PreparedLists;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What is not sent stays as it is.
 */
final class UpdateCoveragePackage extends Action {

	/**
	 * What is needed.
	 *
	 * @param CoveragePackages          $coverage The work.
	 * @param CoveragePackageRepository $packages The packages.
	 * @param CoverageArticleRepository $articles Their articles.
	 * @param PreparedLists             $lists    What readers get.
	 */
	public function __construct(
		private readonly CoveragePackages $coverage,
		private readonly CoveragePackageRepository $packages,
		private readonly CoverageArticleRepository $articles,
		private readonly PreparedLists $lists,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'coverage.update_coverage_package',
			__( 'Change a special coverage', 'pressylo' ),
			__( 'Changes title, text, picture or articles of a special coverage.', 'pressylo' ),
			ActionEffect::Write,
			'manage_coverage',
			InputFields::describe(
				array(
					'coverage_id' => InputFields::id(),
					'version'     => InputFields::id(),
				) + CoveragePackages::get_input_fields(),
				array( 'coverage_id', 'version' )
			),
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
		$row    = $this->coverage->find( $input['coverage_id'] );
		$values = $this->coverage->read( $input, $context->actor, $row );
		$before = $this->articles->find_articles( $row['id'] );
		$this->packages->update( $row['id'], $values, $input['version'] );
		if ( isset( $input['article_ids'] ) ) {
			$this->coverage->save_articles( $row['id'], $input['article_ids'], $context->actor );
		}
		$context->record_change( RecordChange::create( 'coverage_package', $row['id'], $row['title'], array_intersect_key( $row, $values ) + array( 'article_ids' => $before ), $values + array( 'article_ids' => $input['article_ids'] ?? $before ) ) );
		$context->raise_event(
			'coverage_updated',
			array(
				'coverage_id' => $row['id'],
				'old_slug'    => $row['slug'],
				'slug'        => $values['slug'] ?? $row['slug'],
				'url'         => $this->coverage->get_public_url( array_intersect_key( $values, array( 'slug' => true ) ) + $row ),
			)
		);
		$this->lists->mark_as_old();
		return $this->coverage->describe( $this->coverage->find( $row['id'] ), $context->actor );
	}
}
