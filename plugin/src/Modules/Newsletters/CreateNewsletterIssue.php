<?php
/**
 * Action: make an issue.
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
 * It is a draft. Nothing is sent.
 */
final class CreateNewsletterIssue extends Action {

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
			'newsletters.create_newsletter_issue',
			__( 'Make an issue', 'pressylo' ),
			__( 'Makes a draft of an issue. Without article_ids, it takes the articles that the newsletter chooses by itself.', 'pressylo' ),
			ActionEffect::Write,
			'manage_newsletters',
			InputFields::describe(
				array(
					'newsletter_id' => InputFields::id(),
					'subject'       => InputFields::text( 200 ),
					'introduction'  => InputFields::text( 3000 ),
					'article_ids'   => array_diff_key( InputFields::ids( NewsletterIssues::MOST_ARTICLES ), array( 'default' => true ) ),
				),
				array( 'newsletter_id' )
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
	 * @throws ActionException When the newsletter does not exist.
	 */
	public function run( array $input, ActionContext $context ): array {
		$new = $this->issues->create( $this->issues->find_newsletter( $input['newsletter_id'] ), sanitize_text_field( $input['subject'] ), sanitize_textarea_field( $input['introduction'] ), $input['article_ids'] ?? null, $context->actor->user_id );
		$context->record_change( RecordChange::create( 'newsletter_issue', $new['id'], $new['subject'], array(), array( 'status' => $new['status'] ) ) );
		return $this->issues->describe( $new );
	}
}
