<?php
/**
 * Says that a moved website is the real one.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Newsroom;

use Pressylo\Core\Installation;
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
 * After a move the website has a new address. Until a person says so, it could
 * be a copy and contacts nobody.
 */
final class ConfirmSiteAddress extends Action {

	/**
	 * What is needed.
	 *
	 * @param Installation $installation Knows the address.
	 */
	public function __construct( private readonly Installation $installation ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'platform.confirm_site_address',
			__( 'Confirm the address of the website', 'pressylo' ),
			__( 'Says that this is the real website at a new address. Emails and other services work again.', 'pressylo' ),
			ActionEffect::Write,
			'manage_settings',
			InputFields::describe( array() ),
			InputFields::describe( array( 'status' => array( 'type' => 'string' ) ) ),
			AuditGroup::Administration,
			needs_step_up: true,
			is_interactive_only: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Nothing.
	 * @param ActionContext        $context Who is asking.
	 * @return array{status: string}
	 */
	public function run( array $input, ActionContext $context ): array {
		$this->installation->confirm_address();
		$context->record_change( RecordChange::viewed( 'site_address', 0, home_url() ) );
		return array( 'status' => 'done' );
	}
}
