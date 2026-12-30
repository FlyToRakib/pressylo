<?php
/**
 * Action: end push messages on a device.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\WebPush;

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
 * The device is forgotten.
 */
final class UnsubscribeFromPush extends Action {

	/**
	 * What is needed.
	 *
	 * @param ReaderDeviceRepository $devices All devices.
	 */
	public function __construct( private readonly ReaderDeviceRepository $devices ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'web_push.unsubscribe_from_push',
			__( 'End push messages', 'pressylo' ),
			__( 'A browser of a reader gets no push messages any more.', 'pressylo' ),
			ActionEffect::Write,
			'',
			InputFields::describe( array( 'endpoint' => InputFields::text( 1000, 10 ) ) ),
			InputFields::describe( array( 'is_done' => InputFields::flag() ) ),
			AuditGroup::Editorial,
			is_audited: false,
			is_public: true,
			calls_per_minute: 20
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- It is about a device, not about a person.
		$this->devices->forget( $input['endpoint'] );
		return array( 'is_done' => true );
	}
}
