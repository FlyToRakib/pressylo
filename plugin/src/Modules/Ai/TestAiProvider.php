<?php
/**
 * Tests the AI service.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * With one tiny question.
 */
final class TestAiProvider extends Action {

	/**
	 * What is needed.
	 *
	 * @param AiAccount       $account The service.
	 * @param ConnectedAiKeys $keys    Asks.
	 */
	public function __construct(
		private readonly AiAccount $account,
		private readonly ConnectedAiKeys $keys,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'ai.test_ai_provider',
			__( 'Test the AI service', 'pressylo' ),
			__( 'Asks the connected service a tiny question.', 'pressylo' ),
			ActionEffect::Write,
			'manage_ai',
			InputFields::describe( array() ),
			InputFields::describe( array( 'is_working' => InputFields::flag() ) ),
			AuditGroup::Security,
			is_audited: false,
			calls_per_minute: 10,
			saves_itself: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When it does not work.
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- There is nothing to choose.
		list( $provider, $keys ) = $this->account->get() ?? throw ActionException::not_found();
		try {
			$this->keys->test( $provider, $keys );
		} catch ( AiFailure $error ) {
			$this->account->mark( ! $error->is_key_wrong );
			throw new ActionException( 'ai_failed', $error->getMessage(), 409 ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Escaped where it was made.
		}
		$this->account->mark( true );
		return array( 'is_working' => true );
	}
}
