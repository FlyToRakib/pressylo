<?php
/**
 * Changes the settings of a section.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Settings;

use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\SettingsSection;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputValidator;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only the settings that are sent are changed. Settings are the work of a
 * person, not of a program.
 */
final class UpdateSettings extends Action {

	/**
	 * What is needed.
	 *
	 * @param ExtensionRegistries $registries All sections.
	 * @param SettingsRepository  $settings   Their values.
	 * @param InputValidator      $validator  Checks the values.
	 */
	public function __construct(
		private readonly ExtensionRegistries $registries,
		private readonly SettingsRepository $settings,
		private readonly InputValidator $validator,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'platform.update_settings',
			__( 'Change settings', 'pressylo' ),
			__( 'Changes settings of one section. Settings that are not sent stay as they are.', 'pressylo' ),
			ActionEffect::Write,
			'',
			array(
				'type'       => 'object',
				'properties' => array(
					'section' => GetSettings::get_section_schema(),
					'values'  => array(
						'type'                 => 'object',
						'additionalProperties' => true,
						'minProperties'        => 1,
						'maxProperties'        => 200,
					),
				),
				'required'   => array( 'section', 'values' ),
			),
			GetSettings::get_output_schema(),
			AuditGroup::Administration,
			is_interactive_only: true
		);
	}

	/**
	 * Permission of the section.
	 *
	 * @param array<string, mixed> $input Checked input.
	 */
	public function get_permission( array $input ): string {
		return $this->registries->settings_sections->find( $input['section'] )->permission ?? '';
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When the person must confirm who they are.
	 */
	public function run( array $input, ActionContext $context ): array {
		$section    = $input['section'];
		$sent       = (array) $input['values'];
		$definition = $this->registries->settings_sections->find( $section );
		$schema     = $definition->schema ?? array();
		if ( $definition && $definition->needs_step_up && ! $context->actor->has_recent_step_up && ! $context->actor->is_system ) {
			throw ActionException::step_up_required();
		}
		// Defaults of settings that were not sent must not be written.
		$values = array_intersect_key( $this->validator->validate( $sent, array( 'required' => array() ) + $schema ), $sent );

		if ( $definition instanceof SettingsSection && $definition->check ) {
			( $definition->check )( $values, $this->settings->get( $section ) );
		}
		list( $before, $after ) = $this->settings->update( $section, $values );

		$change = RecordChange::create( 'settings', 0, $definition->label ?? $section, $before, $after );
		if ( $change->changes ) {
			$context->record_change( $change );
		}
		return array(
			'values'      => (object) $this->settings->get( $section ),
			'set_secrets' => $this->settings->get_secret_names( $section ),
		);
	}
}
