<?php
/**
 * Disconnects Cloudflare.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\PageCache;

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
 * Only our own rules are taken away.
 */
final class DisconnectCdn extends Action {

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
			'platform.disconnect_cdn',
			__( 'Disconnect Cloudflare', 'pressylo' ),
			__( 'Takes our two rules at Cloudflare away and forgets the key.', 'pressylo' ),
			ActionEffect::Write,
			'manage_cache',
			InputFields::describe( array() ),
			InputFields::describe( PageCacheStatus::get_fields() ),
			AuditGroup::Security,
			needs_step_up: true,
			is_interactive_only: true,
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
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Nothing is asked.
		$this->cloudflare->disconnect();
		$context->record_change( RecordChange::create( 'connected_account', 0, 'Cloudflare', array( 'is_connected' => true ), array( 'is_connected' => false ) ) );
		return $this->status->describe();
	}
}
