<?php
/**
 * Action: results of an issue.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Newsletters;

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
 * Numbers only, never names.
 */
final class GetIssueReport extends Action {

	/**
	 * What is needed.
	 *
	 * @param NewsletterIssues $issues Their rules.
	 */
	public function __construct( private readonly NewsletterIssues $issues ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'newsletters.get_issue_report',
			__( 'Show the results of an issue', 'pressylo' ),
			__( 'Tells how many people got an issue, opened it and came to the website.', 'pressylo' ),
			ActionEffect::Read,
			'manage_newsletters',
			InputFields::describe( array( 'issue_id' => InputFields::id() ) ),
			InputFields::describe(
				array(
					'status'       => InputFields::choice( NewsletterIssueRepository::STATES ),
					'total_count'  => array( 'type' => 'integer' ),
					'sent_count'   => array( 'type' => 'integer' ),
					'failed_count' => array( 'type' => 'integer' ),
					'open_count'   => array( 'type' => 'integer' ),
					'click_count'  => array( 'type' => 'integer' ),
				)
			)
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
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- It is the same for everybody who may see it.
		return array_intersect_key( $this->issues->find( $input['issue_id'] ), array_flip( array( 'status', 'total_count', 'sent_count', 'failed_count', 'open_count', 'click_count' ) ) );
	}
}
