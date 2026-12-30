<?php
/**
 * Action: make a newsletter.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Newsletters;

use Pressylo\Modules\Readers\Readers;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Readers can choose it at once.
 */
final class CreateNewsletter extends Action {

	/**
	 * What is needed.
	 *
	 * @param Newsletters $newsletters Their rules.
	 */
	public function __construct( private readonly Newsletters $newsletters ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'newsletters.create_newsletter',
			__( 'Make a newsletter', 'pressylo' ),
			__( 'Makes a newsletter that readers can sign up for. It can be filled by a plan or by hand.', 'pressylo' ),
			ActionEffect::Write,
			'manage_newsletters',
			InputFields::describe( Newsletters::get_input_fields(), array( 'name' ) ),
			InputFields::describe( Newsletters::get_fields() ),
			AuditGroup::Administration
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
		$new = $this->newsletters->save( null, $input, 0, $context->actor->user_id );
		$context->record_change( RecordChange::create( 'newsletter', $new['id'], $new['name'], array(), array( 'is_active' => $new['is_active'] ) ) );
		return $new;
	}
}
