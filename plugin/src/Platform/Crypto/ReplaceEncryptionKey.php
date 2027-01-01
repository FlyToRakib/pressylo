<?php
/**
 * Makes a new encryption key.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Crypto;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Jobs\JobRunner;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For a key that lies in the database. One in wp-config.php is replaced there,
 * and then everything is encrypted again by itself.
 */
final class ReplaceEncryptionKey extends Action {

	/**
	 * What is needed.
	 *
	 * @param EncryptionKey $key      The key.
	 * @param JobRunner     $jobs     Encrypts everything again.
	 * @param Database      $database Tells when the change is undone.
	 */
	public function __construct(
		private readonly EncryptionKey $key,
		private readonly JobRunner $jobs,
		private readonly Database $database,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'platform.replace_encryption_key',
			__( 'Replace the encryption key', 'pressylo' ),
			__( 'Makes a new key for secrets and news tips. Everything is encrypted again in the background, and nothing is lost.', 'pressylo' ),
			ActionEffect::Write,
			'manage_settings',
			InputFields::describe( array() ),
			InputFields::describe( array( 'is_being_replaced' => array( 'type' => 'boolean' ) ) ),
			AuditGroup::Security,
			needs_step_up: true,
			is_interactive_only: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When the key is in wp-config.php or is being replaced already.
	 */
	public function run( array $input, ActionContext $context ): array {
		if ( $this->key->is_in_config_file() ) {
			throw new ActionException( 'key_in_config_file', esc_html__( 'This key is in wp-config.php. Please replace it there.', 'pressylo' ), 409 );
		}
		$this->database->after_rollback( $this->key->read_again( ... ) );
		$this->key->lock();
		if ( $this->key->get_old_names() ) {
			throw new ActionException( 'key_is_being_replaced', esc_html__( 'The key was replaced a short time ago. Please wait until tomorrow.', 'pressylo' ), 409 );
		}
		$this->key->replace();
		$this->jobs->add( RenewEncryptionJob::KEY, array(), $context->actor->user_id );
		$context->record_change( RecordChange::create( 'settings', 0, __( 'Encryption key', 'pressylo' ), array(), array( 'encryption_key' => '*** ' . __( 'new', 'pressylo' ) ) ) );
		return array( 'is_being_replaced' => true );
	}
}
