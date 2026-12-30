<?php
/**
 * Shows how far the setup is.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Setup;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Also what it proposes and what comes afterwards.
 */
final class GetSetupProgress extends Action {

	/**
	 * What is needed.
	 *
	 * @param SetupView $view Describes it.
	 */
	public function __construct( private readonly SetupView $view ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'platform.get_setup_progress',
			__( 'Show the setup', 'pressylo' ),
			__( 'Shows which steps of the setup are done, what fits the newspaper, and what should come next.', 'pressylo' ),
			ActionEffect::Read,
			'manage_settings',
			array(
				'type'       => 'object',
				'properties' => array(),
			),
			SetupView::get_schema()
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Empty.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed -- There is nothing to send.
		return $this->view->describe( $context->actor );
	}
}
