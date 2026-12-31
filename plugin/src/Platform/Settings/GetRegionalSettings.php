<?php
/**
 * Shows language, time zone and form of a date.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Settings;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * With all choices and an example of each.
 */
final class GetRegionalSettings extends Action {

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'platform.get_regional_settings',
			__( 'Show language and time', 'pressylo' ),
			__( 'Shows the language of the website, its time zone and how a date is written.', 'pressylo' ),
			ActionEffect::Read,
			'manage_settings',
			InputFields::describe( array() ),
			RegionalSettings::get_schema()
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Nothing.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Nothing is asked.
		return RegionalSettings::describe();
	}
}
