<?php
/**
 * Changes how long data is kept.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Retention;

use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A longer time is valid at once, a shorter one after 7 days.
 */
final class UpdateDataRetention extends Action {

	/**
	 * What is needed.
	 *
	 * @param ExtensionRegistries $registries All kinds of data.
	 * @param DataRetention       $retention  What was chosen.
	 * @param GetDataRetention    $reader     Describes the result.
	 */
	public function __construct(
		private readonly ExtensionRegistries $registries,
		private readonly DataRetention $retention,
		private readonly GetDataRetention $reader,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'platform.update_data_retention',
			__( 'Change how long data is kept', 'pressylo' ),
			__( 'Changes the time for one kind of data. 0 days means for ever. A shorter time begins after 7 days.', 'pressylo' ),
			ActionEffect::Write,
			'manage_settings',
			GetDataRetention::get_choice_schema(),
			GetDataRetention::get_output_schema(),
			AuditGroup::Administration,
			needs_step_up: true,
			is_interactive_only: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When the time is too short.
	 */
	public function run( array $input, ActionContext $context ): array {
		$rule = $this->registries->retention_rules->find( $input['key'] ) ?? throw ActionException::not_found();
		$days = $input['days'];
		if ( 0 !== $days && $days < $rule->fewest_days ) {
			/* translators: %s: number of days. */
			throw ActionException::invalid_input( array( 'days' => esc_html( sprintf( __( 'At least %s days are needed.', 'pressylo' ), number_format_i18n( $rule->fewest_days ) ) ) ) );
		}
		$before = $this->retention->get( $rule );
		$this->retention->update( $rule, $days );
		$change = RecordChange::create( 'retention_rule', 0, $rule->label, $before, $this->retention->get( $rule ) );
		if ( null !== $this->retention->get( $rule )['next_days'] ) {
			$context->raise_event(
				'data_retention_shortened',
				array(
					'key'       => $rule->key,
					'label'     => $rule->label,
					'days'      => $days,
					'due_count' => ( $rule->count_due )( DataRetention::get_moment( $days ) ),
					'user_id'   => $context->actor->user_id,
				)
			);
		}
		if ( $change->changes ) {
			$context->record_change( $change );
		}
		return $this->reader->describe();
	}
}
