<?php
/**
 * Action: change an issue.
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
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only as long as it is a draft.
 */
final class UpdateNewsletterIssue extends Action {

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
			'newsletters.update_newsletter_issue',
			__( 'Change an issue', 'pressylo' ),
			__( 'Changes subject, words and articles of an issue that was not sent yet.', 'pressylo' ),
			ActionEffect::Write,
			'manage_newsletters',
			InputFields::describe(
				array(
					'issue_id' => InputFields::id(),
					'version'  => InputFields::id(),
				) + InputFields::make_optional(
					array(
						'subject'      => InputFields::text( 200, 1 ),
						'introduction' => InputFields::text( 3000 ),
						'article_ids'  => InputFields::ids( NewsletterIssues::MOST_ARTICLES ),
					)
				),
				array( 'issue_id', 'version' )
			),
			InputFields::describe( NewsletterIssues::get_fields() ),
			AuditGroup::Editorial
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When it is too late.
	 */
	public function run( array $input, ActionContext $context ): array {
		$changes = array_intersect_key( $input, array_flip( array( 'subject', 'introduction', 'article_ids' ) ) );
		if ( isset( $changes['subject'] ) ) {
			$changes['subject'] = sanitize_text_field( $changes['subject'] );
		}
		if ( isset( $changes['introduction'] ) ) {
			$changes['introduction'] = sanitize_textarea_field( $changes['introduction'] );
		}
		$old = $this->issues->find( $input['issue_id'] );
		$new = $this->issues->update( $old, $changes, $input['version'] );
		$context->record_change( RecordChange::create( 'newsletter_issue', $new['id'], $new['subject'], array( 'subject' => $old['subject'] ), array( 'subject' => $new['subject'] ) ) );
		return $this->issues->describe( $new );
	}
}
