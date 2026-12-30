<?php
/**
 * Shows how long data is kept.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Retention;

use Pressylo\Core\Installation;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\RetentionRule;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Also tells how much would go with another time, before anybody chooses it.
 */
final class GetDataRetention extends Action {

	/**
	 * What is needed.
	 *
	 * @param ExtensionRegistries $registries   All kinds of data.
	 * @param DataRetention       $retention    What was chosen.
	 * @param Installation        $installation What happens at the end.
	 */
	public function __construct(
		private readonly ExtensionRegistries $registries,
		private readonly DataRetention $retention,
		private readonly Installation $installation,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'platform.get_data_retention',
			__( 'Show how long data is kept', 'pressylo' ),
			__( 'Lists each kind of data with its time. With "preview", it also counts what another time would remove.', 'pressylo' ),
			ActionEffect::Read,
			'manage_settings',
			array(
				'type'       => 'object',
				'properties' => array(
					'preview' => self::get_choice_schema(),
				),
			),
			self::get_output_schema(),
			is_interactive_only: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Not needed.
	 * @return array<string, mixed>
	 * @throws ActionException When there is no such kind of data.
	 */
	public function run( array $input, ActionContext $context ): array {
		unset( $context );
		$due_count = null;
		if ( isset( $input['preview'] ) ) {
			$rule      = $this->registries->retention_rules->find( $input['preview']['key'] ) ?? throw ActionException::not_found();
			$days      = $input['preview']['days'];
			$due_count = $days > 0 ? ( $rule->count_due )( DataRetention::get_moment( $days ) ) : 0;
		}
		return $this->describe( $due_count );
	}

	/**
	 * The whole answer.
	 *
	 * @param int|null $due_count What another time would remove.
	 * @return array<string, mixed>
	 */
	public function describe( ?int $due_count = null ): array {
		return array(
			'rules'           => $this->describe_rules(),
			'due_count'       => $due_count,
			'is_data_deleted' => $this->installation->is_data_deleted_at_the_end(),
		);
	}

	/**
	 * All kinds of data with their time.
	 *
	 * @return list<array<string, mixed>>
	 */
	private function describe_rules(): array {
		return array_values(
			array_map(
				fn( RetentionRule $rule ): array => array(
					'key'         => $rule->key,
					'label'       => $rule->label,
					'fewest_days' => $rule->fewest_days,
				) + $this->retention->get( $rule ),
				$this->registries->retention_rules->get_all()
			)
		);
	}

	/**
	 * Schema of one kind of data with its time.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_choice_schema(): array {
		return InputFields::describe(
			array(
				'key'  => InputFields::text( 100, 1 ),
				'days' => array(
					'type'    => 'integer',
					'minimum' => 0,
					'maximum' => 3650,
				),
			)
		);
	}

	/**
	 * Schema of the answer.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_output_schema(): array {
		return InputFields::describe(
			array(
				'rules'           => InputFields::describe_list(
					array(
						'key'         => array( 'type' => 'string' ),
						'label'       => array( 'type' => 'string' ),
						'fewest_days' => array( 'type' => 'integer' ),
						'days'        => array( 'type' => 'integer' ),
						'next_days'   => array( 'type' => array( 'integer', 'null' ) ),
						'starts_at'   => array( 'type' => array( 'string', 'null' ) ),
					)
				),
				'due_count'       => array( 'type' => array( 'integer', 'null' ) ),
				// Whether everything goes when the plugin is deleted.
				'is_data_deleted' => array( 'type' => 'boolean' ),
			)
		);
	}
}
