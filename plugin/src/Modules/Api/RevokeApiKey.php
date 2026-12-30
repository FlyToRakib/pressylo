<?php
/**
 * Ends a key.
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
 * It stops at once and cannot come back.
 */
final class RevokeApiKey extends Action {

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
			'api.revoke_api_key',
			__( 'End an API key', 'pressylo' ),
			__( 'A program with this key can do nothing any more.', 'pressylo' ),
			ActionEffect::Write,
			'manage_api',
			InputFields::describe( array( 'key_id' => InputFields::id() ) ),
			InputFields::describe( ApiKeys::get_fields() ),
			AuditGroup::Security,
			is_interactive_only: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When there is no such key.
	 */
	public function run( array $input, ActionContext $context ): array {
		$row = $this->keys->find( $input['key_id'] );
		$this->keys->revoke( $row );
		$context->record_change( RecordChange::create( 'api_key', $row['id'], $row['name'], array( 'is_active' => null === $row['revoked_at'] ), array( 'is_active' => false ) ) );
		return ApiKeys::describe( $this->keys->find( $row['id'] ) );
	}
}
