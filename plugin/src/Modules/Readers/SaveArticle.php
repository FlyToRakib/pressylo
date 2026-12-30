<?php
/**
 * Action: save an article for later.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Readers;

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
 * For the person who is signed in. Not in the audit log: it is private and there are millions.
 */
final class SaveArticle extends Action {

	/**
	 * What is needed.
	 *
	 * @param ReaderShelf $shelf What readers save and follow.
	 */
	public function __construct( private readonly ReaderShelf $shelf ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'readers.save_article',
			__( 'Save an article', 'pressylo' ),
			__( 'Puts a public article on the own reading list.', 'pressylo' ),
			ActionEffect::Write,
			'',
			InputFields::describe( array( 'article_id' => InputFields::id() ) ),
			InputFields::describe( array( 'is_done' => InputFields::flag() ) ),
			AuditGroup::Security,
			is_audited: false,
			calls_per_minute: 60,
			is_interactive_only: true,
			is_about_own_account: true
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
		$this->shelf->save( $context->actor->user_id, $input['article_id'] );
		return array( 'is_done' => true );
	}
}
