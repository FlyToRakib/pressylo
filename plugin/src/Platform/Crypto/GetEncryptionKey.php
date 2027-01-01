<?php
/**
 * Tells where the encryption key is. Never the key.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Crypto;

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
 * For the page about security.
 */
final class GetEncryptionKey extends Action {

	/**
	 * What is needed.
	 *
	 * @param EncryptionKey $key The key.
	 */
	public function __construct(
		private readonly EncryptionKey $key,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'platform.get_encryption_key',
			__( 'Look at the state of the encryption key', 'pressylo' ),
			__( 'Tells where the key is and whether it is being replaced. Never the key itself.', 'pressylo' ),
			ActionEffect::Read,
			'manage_settings',
			InputFields::describe( array() ),
			InputFields::describe(
				array(
					'is_in_config_file' => array( 'type' => 'boolean' ),
					'is_being_replaced' => array( 'type' => 'boolean' ),
				)
			),
			AuditGroup::Security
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
		return array(
			'is_in_config_file' => $this->key->is_in_config_file(),
			'is_being_replaced' => $this->key->is_being_replaced(),
		);
	}
}
