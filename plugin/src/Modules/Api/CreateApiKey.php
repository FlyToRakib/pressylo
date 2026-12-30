<?php
/**
 * Makes a key.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Api;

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
 * The answer shows the key once.
 */
final class CreateApiKey extends Action {

	/**
	 * What is needed.
	 *
	 * @param ApiKeys $keys Their rules.
	 */
	public function __construct( private readonly ApiKeys $keys ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'api.create_api_key',
			__( 'Create an API key', 'pressylo' ),
			__( 'Makes a key for a program. It never has more rights than its person.', 'pressylo' ),
			ActionEffect::Write,
			'manage_api',
			InputFields::describe( ApiKeys::get_input_fields(), array( 'name', 'permissions' ) ),
			InputFields::describe( ApiKeys::get_fields() + array( 'secret' => array( 'type' => 'string' ) ) ),
			AuditGroup::Security,
			is_interactive_only: true,
			needs_step_up: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When something is wrong.
	 */
	public function run( array $input, ActionContext $context ): array {
		list( $row, $secret ) = $this->keys->create( $input, $context->actor );
		$description          = ApiKeys::describe( $row );
		$context->record_change( RecordChange::create( 'api_key', $row['id'], $row['name'], array(), array_intersect_key( $description, array_flip( array( 'permissions', 'section_ids', 'allowed_addresses', 'expires_at' ) ) ) ) );
		return $description + array( 'secret' => $secret );
	}
}
