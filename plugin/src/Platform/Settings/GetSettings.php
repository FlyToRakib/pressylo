<?php
/**
 * Shows the settings of a section.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Settings;

use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Secrets are only named, never sent.
 */
final class GetSettings extends Action {

	/**
	 * What is needed.
	 *
	 * @param ExtensionRegistries $registries All sections.
	 * @param SettingsRepository  $settings   Their values.
	 */
	public function __construct(
		private readonly ExtensionRegistries $registries,
		private readonly SettingsRepository $settings,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'platform.get_settings',
			__( 'Show settings', 'pressylo' ),
			__( 'Shows all settings of one section.', 'pressylo' ),
			ActionEffect::Read,
			'',
			array(
				'type'       => 'object',
				'properties' => array( 'section' => self::get_section_schema() ),
				'required'   => array( 'section' ),
			),
			self::get_output_schema(),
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
	 */
	public function run( array $input, ActionContext $context ): array {
		return array(
			'values'      => (object) $this->settings->get( $input['section'] ),
			'set_secrets' => $this->settings->get_secret_names( $input['section'] ),
		);
	}

	/**
	 * Schema of a section name.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_section_schema(): array {
		return array(
			'type'      => 'string',
			'pattern'   => '^[a-z][a-z0-9_]*$',
			'maxLength' => 100,
		);
	}

	/**
	 * Schema of the answer.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_output_schema(): array {
		return array(
			'type'       => 'object',
			'properties' => array(
				'values'      => array(
					'type'                 => 'object',
					'additionalProperties' => true,
				),
				'set_secrets' => array(
					'type'  => 'array',
					'items' => array( 'type' => 'string' ),
				),
			),
			'required'   => array( 'values', 'set_secrets' ),
		);
	}
}
