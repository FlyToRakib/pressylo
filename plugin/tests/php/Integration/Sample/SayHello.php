<?php
/**
 * An action for everybody.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Sample;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

/**
 * Says hello.
 */
final class SayHello extends Action {

	protected function define(): ActionDefinition {
		return new ActionDefinition( 'sample.say_hello', 'Say hello', 'Greets a visitor.', ActionEffect::Read, '', InputFields::describe( array() ), InputFields::describe( array( 'text' => array( 'type' => 'string' ) ) ), is_public: true, calls_per_minute: 3 );
	}

	public function run( array $input, ActionContext $context ): array {
		return array( 'text' => 'Hello' );
	}
}
