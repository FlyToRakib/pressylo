<?php
/**
 * An action with a mistake.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Sample;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;

/**
 * Changes data without a group in the audit log.
 */
final class BrokenAction extends Action {

	protected function define(): ActionDefinition {
		return new ActionDefinition( 'sample.break_things', 'Break', 'Breaks.', ActionEffect::Write, 'manage_notes', array(), array() );
	}

	public function run( array $input, ActionContext $context ): array {
		return array();
	}
}
