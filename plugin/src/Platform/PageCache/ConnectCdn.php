<?php
/**
 * Connects Cloudflare.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\PageCache;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;
use Pressylo\Platform\Http\OutsideRequestException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The key is checked, kept encrypted and never shown again.
 */
final class ConnectCdn extends Action {

	/**
	 * What is needed.
	 *
	 * @param Cloudflare      $cloudflare Asks Cloudflare.
	 * @param PageCacheStatus $status     What people see afterwards.
	 */
	public function __construct(
		private readonly Cloudflare $cloudflare,
		private readonly PageCacheStatus $status,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'platform.connect_cdn',
			__( 'Connect Cloudflare', 'pressylo' ),
			__( 'Checks the key, sets two rules at Cloudflare and lets it keep public pages.', 'pressylo' ),
			ActionEffect::Write,
			'manage_cache',
			InputFields::describe( array( 'api_token' => InputFields::text( 200 ) ) ),
			InputFields::describe( PageCacheStatus::get_fields() ),
			AuditGroup::Security,
			needs_step_up: true,
			is_interactive_only: true,
			calls_per_minute: 5,
			saves_itself: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When Cloudflare does not accept the key.
	 */
	public function run( array $input, ActionContext $context ): array {
		$token = trim( $input['api_token'] );
		if ( 1 !== preg_match( '/^[A-Za-z0-9_-]{30,200}$/D', $token ) ) {
			throw ActionException::invalid_input( array( 'api_token' => esc_html__( 'This does not look like a key of Cloudflare.', 'pressylo' ) ) );
		}
		try {
			$this->cloudflare->connect( $token, $context->actor->user_id );
		} catch ( OutsideRequestException $error ) {
			throw ActionException::invalid_input( array( 'api_token' => esc_html( $error->getMessage() ) ) );
		}
		$context->record_change( RecordChange::create( 'connected_account', 0, 'Cloudflare', array( 'is_connected' => false ), array( 'is_connected' => true ) ) );
		return $this->status->describe();
	}
}
