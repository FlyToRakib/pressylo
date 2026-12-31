<?php
/**
 * Puts an article into special coverage.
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
 * A new article stands first in a package.
 */
final class UpdateArticleCoverage extends Action {

	/**
	 * What is needed.
	 *
	 * @param ArticleCoverage $coverage The work.
	 */
	public function __construct( private readonly ArticleCoverage $coverage ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'coverage.update_article_coverage',
			__( 'Choose the special coverage of an article', 'pressylo' ),
			__( 'Puts an article into exactly these packages of special coverage. In a new one it stands first.', 'pressylo' ),
			ActionEffect::Write,
			'manage_coverage',
			InputFields::describe(
				array(
					'article_id'   => InputFields::id(),
					'coverage_ids' => array_diff_key( InputFields::ids( ArticleCoverage::MOST_PACKAGES ), array( 'default' => true ) ),
				)
			),
			InputFields::describe( ArticleCoverage::get_fields() ),
			AuditGroup::Editorial
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When something does not exist.
	 */
	public function run( array $input, ActionContext $context ): array {
		$this->coverage->save( $input['article_id'], $input['coverage_ids'], $context );
		return $this->coverage->describe( $input['article_id'], $context->actor );
	}
}
