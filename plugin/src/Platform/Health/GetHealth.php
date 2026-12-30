<?php
/**
 * Shows whether everything works.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Health;

use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Errors\ErrorReporter;
use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Runs all checks of the modules.
 */
final class GetHealth extends Action {

	/**
	 * What is needed.
	 *
	 * @param ExtensionRegistries $registries All checks.
	 * @param ErrorReporter       $errors     The latest errors.
	 */
	public function __construct(
		private readonly ExtensionRegistries $registries,
		private readonly ErrorReporter $errors,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		$text = array( 'type' => 'string' );
		return new ActionDefinition(
			'platform.get_health',
			__( 'Show health', 'pressylo' ),
			__( 'Checks tables, jobs, keys and connections, and lists the latest errors.', 'pressylo' ),
			ActionEffect::Read,
			'view_health',
			array(
				'type'       => 'object',
				'properties' => array(),
			),
			InputFields::describe(
				array(
					'checks' => InputFields::describe_list(
						array(
							'key'       => $text,
							'label'     => $text,
							'is_advice' => array( 'type' => 'boolean' ),
							'problems'  => array(
								'type'  => 'array',
								'items' => $text,
							),
						)
					),
					'errors' => InputFields::describe_list(
						array(
							'reference'   => $text,
							'happened_at' => $text,
							'place'       => $text,
							'error'       => $text,
							'file'        => $text,
						)
					),
				)
			)
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Not needed.
	 * @param ActionContext        $context Not needed.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array {
		unset( $input, $context );
		$checks = array();
		foreach ( $this->registries->health_checks->get_all() as $check ) {
			try {
				$problems = ( $check->find_problems )();
			} catch ( Throwable $error ) {
				/* translators: %s: reference number of an error. */
				$problems = array( sprintf( __( 'This check does not work. Reference: %s', 'pressylo' ), $this->errors->report( $error, $check->key ) ) );
			}
			$checks[] = array(
				'key'       => $check->key,
				'label'     => $check->label,
				'is_advice' => $check->is_advice,
				'problems'  => $problems,
			);
		}
		return array(
			'checks' => $checks,
			'errors' => $this->errors->get_recent(),
		);
	}
}
