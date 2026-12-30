<?php
/**
 * Action: change a newsletter.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Newsletters;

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
 * Also switches it on and off.
 */
final class UpdateNewsletter extends Action {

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
			'newsletters.update_newsletter',
			__( 'Change a newsletter', 'pressylo' ),
			__( 'Changes name, plan and content rule of a newsletter, or switches it on or off.', 'pressylo' ),
			ActionEffect::Write,
			'manage_newsletters',
			InputFields::describe(
				array(
					'newsletter_id' => InputFields::id(),
					'version'       => InputFields::id(),
				) + InputFields::make_optional( Newsletters::get_input_fields() ),
				array( 'newsletter_id', 'version' )
			),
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
		$old = $this->newsletters->get( $input['newsletter_id'] );
		$new = $this->newsletters->save( $this->newsletters->find( $old['id'] ), $input + $old, $input['version'], $context->actor->user_id );
		$context->record_change(
			RecordChange::create(
				'newsletter',
				$new['id'],
				$new['name'],
				array(
					'is_active'    => $old['is_active'],
					'is_automatic' => $old['is_automatic'],
				),
				array(
					'is_active'    => $new['is_active'],
					'is_automatic' => $new['is_automatic'],
				)
			)
		);
		return $new;
	}
}
