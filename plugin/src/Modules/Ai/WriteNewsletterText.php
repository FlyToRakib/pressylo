<?php
/**
 * Action: words of a newsletter.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A person takes them, or not.
 */
final class WriteNewsletterText extends Action {

	/**
	 * What is needed.
	 *
	 * @param NewsletterWords $words Writes them.
	 */
	public function __construct( private readonly NewsletterWords $words ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'ai.write_newsletter_text',
			__( 'Write the words of a newsletter', 'pressylo' ),
			__( 'Suggests a subject and a short introduction from the articles of an issue.', 'pressylo' ),
			ActionEffect::Write,
			'use_ai',
			InputFields::describe( array( 'article_ids' => InputFields::ids( 30 ) ) ),
			InputFields::describe(
				array(
					'subject'      => array( 'type' => 'string' ),
					'introduction' => array( 'type' => 'string' ),
				)
			),
			AuditGroup::Editorial,
			is_audited: false,
			calls_per_minute: 20,
			saves_itself: true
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
		return $this->words->write( $input['article_ids'], $context->actor->user_id );
	}
}
