<?php
/**
 * Action: list issues.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Newsletters;

use Pressylo\Platform\Access\AccessScope;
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
 * The newest first.
 */
final class ListNewsletterIssues extends Action {

	/**
	 * What is needed.
	 *
	 * @param NewsletterIssueRepository $issues All issues.
	 * @param NewsletterIssues          $rules  Their rules.
	 */
	public function __construct(
		private readonly NewsletterIssueRepository $issues,
		private readonly NewsletterIssues $rules,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'newsletters.list_newsletter_issues',
			__( 'Show issues of newsletters', 'pressylo' ),
			__( 'Lists issues of newsletters with their state and results, the newest first.', 'pressylo' ),
			ActionEffect::Read,
			'manage_newsletters',
			InputFields::describe(
				array_diff_key(
					ListQuery::get_schema_fields(
						array(
							'newsletter_id' => InputFields::id(),
							'status'        => InputFields::choice( NewsletterIssueRepository::STATES ),
						),
						array( '-id' )
					),
					array( 'fields' => true )
				),
				array()
			),
			InputFields::describe_page( NewsletterIssues::get_fields() )
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- They are the same for everybody who may see them.
		return $this->issues->list( AccessScope::everything(), ListQuery::from_input( $input ) )->to_output( $this->rules->describe( ... ) );
	}
}
