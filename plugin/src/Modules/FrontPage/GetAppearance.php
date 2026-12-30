<?php
/**
 * Shows how the website looks.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\FrontPage;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Theme\ThemeSupport;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fields come from the theme, so a child theme can add its own.
 */
final class GetAppearance extends Action {

	/**
	 * What is needed.
	 *
	 * @param Appearance $appearance The settings.
	 */
	public function __construct( private readonly Appearance $appearance ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'front_page.get_appearance',
			__( 'Show the appearance', 'pressylo' ),
			__( 'Shows the settings of the theme: ready style, color, fonts, header and light or dark.', 'pressylo' ),
			ActionEffect::Read,
			'manage_appearance',
			InputFields::describe( array() ),
			self::get_output_schema()
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- It is the same for everybody who may see it.
		return self::describe( $this->appearance );
	}
	/**
	 * Schema of the answer.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_output_schema(): array {
		$text = array( 'type' => 'string' );
		return InputFields::describe(
			array(
				'theme_name'   => $text,
				'is_supported' => array( 'type' => 'boolean' ),
				'preview_url'  => $text,
				'fields'       => InputFields::describe_list(
					array(
						'key'     => $text,
						'label'   => $text,
						'help'    => $text,
						'kind'    => InputFields::choice( array( 'choice', 'color', 'switch' ) ),
						'choices' => InputFields::describe_list(
							array(
								'value' => $text,
								'label' => $text,
								'sets'  => array(
									'type'                 => 'object',
									'additionalProperties' => array( 'type' => array( 'string', 'boolean' ) ),
								),
							)
						),
					)
				),
				'values'       => array(
					'type'                 => 'object',
					'additionalProperties' => array( 'type' => array( 'string', 'boolean' ) ),
				),
			)
		);
	}

	/**
	 * The answer.
	 *
	 * @param Appearance $appearance The settings.
	 * @return array<string, mixed>
	 */
	public static function describe( Appearance $appearance ): array {
		$fields = array();
		foreach ( ThemeSupport::get_appearance_fields() as $key => $field ) {
			$choices = array();
			foreach ( (array) ( $field['choices'] ?? array() ) as $value => $label ) {
				$choices[] = array(
					'value' => (string) $value,
					'label' => (string) $label,
					'sets'  => (object) ( $field['sets'][ $value ] ?? array() ),
				);
			}
			$fields[] = array(
				'key'     => $key,
				'label'   => (string) ( $field['label'] ?? $key ),
				'help'    => (string) ( $field['help'] ?? '' ),
				'kind'    => (string) ( $field['kind'] ?? 'choice' ),
				'choices' => $choices,
			);
		}
		return array(
			'theme_name'   => wp_strip_all_tags( (string) wp_get_theme()->get( 'Name' ) ),
			'is_supported' => ThemeSupport::is_declared(),
			'preview_url'  => Appearance::get_preview_url(),
			'fields'       => $fields,
			'values'       => (object) $appearance->get_values(),
		);
	}
}
