<?php
/**
 * Templates of photocards.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Photocards;

use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Brand\Brand;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Ten come with the plugin. A newspaper changes them or adds own ones.
 */
final class PhotocardTemplates {

	public const MOST = 50;

	/**
	 * What is needed.
	 *
	 * @param PhotocardTemplateRepository $rows  Changes and own templates.
	 * @param Brand                       $brand Main color.
	 */
	public function __construct( private readonly PhotocardTemplateRepository $rows, private readonly Brand $brand ) {
	}

	/**
	 * Choices of a template.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_setting_fields(): array {
		return array(
			// Empty takes the color of the newspaper.
			'color'        => array(
				'type'    => 'string',
				'pattern' => '^(#[0-9a-fA-F]{6})?$',
				'default' => '',
			),
			// What stands beside the name of the newspaper.
			'corner'       => array( 'default' => 'date' ) + InputFields::choice( array( 'date', 'address', 'text', 'none' ) ),
			'corner_text'  => InputFields::text( 60 ),
			// Side of the sign and the name.
			'logo_place'   => array( 'default' => 'start' ) + InputFields::choice( array( 'start', 'end' ) ),
			// Where the headline stands beside a photo.
			'text_place'   => array( 'default' => 'below' ) + InputFields::choice( array( 'below', 'above' ) ),
			// Color behind the words. Empty takes the one of the design.
			'ground'       => array(
				'type'    => 'string',
				'pattern' => '^(#[0-9a-fA-F]{6})?$',
				'default' => '',
			),
			'shows_label'  => array( 'default' => true ) + InputFields::flag(),
			'shows_credit' => array( 'default' => true ) + InputFields::flag(),
			'has_frame'    => InputFields::flag(),
		);
	}

	/**
	 * Schema of a template.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		return array(
			'template_key' => array( 'type' => 'string' ),
			'version'      => array( 'type' => 'integer' ),
			'name'         => array( 'type' => 'string' ),
			'design'       => InputFields::choice( array_column( CardDesign::cases(), 'value' ) ),
			'is_active'    => InputFields::flag(),
			'is_own'       => InputFields::flag(),
			'settings'     => InputFields::describe( self::get_setting_fields() ),
		);
	}

	/**
	 * All templates. "version" is 0 for one that nobody has changed.
	 *
	 * @return array<string, array{template_key: string, version: int, name: string, design: string, is_active: bool, is_own: bool, settings: array<string, mixed>}> By key.
	 */
	public function get_all(): array {
		$standard  = array_map( static fn( array $field ): mixed => $field['default'], self::get_setting_fields() );
		$templates = array();
		foreach ( CardDesign::cases() as $design ) {
			$templates[ $design->value ] = array(
				'template_key' => $design->value,
				'version'      => 0,
				'name'         => $design->get_label(),
				'design'       => $design->value,
				'is_active'    => true,
				'is_own'       => false,
				'settings'     => $standard,
			);
		}
		foreach ( $this->rows->find_all() as $row ) {
			$known                             = $templates[ $row['template_key'] ] ?? null;
			$templates[ $row['template_key'] ] = array(
				'template_key' => $row['template_key'],
				'version'      => $row['lock_version'],
				'name'         => '' === $row['name'] && $known ? $known['name'] : $row['name'],
				'design'       => $row['design'],
				'is_active'    => $row['is_active'],
				'is_own'       => null === $known,
				'settings'     => array_intersect_key( $row['settings'], $standard ) + $standard,
			);
		}
		return $templates;
	}

	/**
	 * One template.
	 *
	 * @param string $key Its key.
	 * @return array{template_key: string, version: int, name: string, design: string, is_active: bool, is_own: bool, settings: array<string, mixed>}
	 * @throws ActionException When it does not exist.
	 */
	public function find( string $key ): array {
		return $this->get_all()[ $key ] ?? throw ActionException::not_found();
	}

	/**
	 * The first active template of a design. Without one, a plainer design.
	 *
	 * @param CardDesign ...$designs The most wanted first.
	 * @return string Its key. Empty when all are switched off.
	 */
	public function choose( CardDesign ...$designs ): string {
		$active = array_filter( $this->get_all(), static fn( array $template ): bool => $template['is_active'] );
		foreach ( $designs as $design ) {
			$found = array_filter( $active, static fn( array $template ): bool => $design->value === $template['design'] );
			// Own ones come first, because somebody made them on purpose.
			$own = array_filter( $found, static fn( array $template ): bool => $template['is_own'] );
			if ( $found ) {
				return (string) array_key_first( $own ? $own : $found );
			}
		}
		return '';
	}

	/**
	 * Colors and choices for the painter.
	 *
	 * @param array<string, mixed> $settings Of a template.
	 */
	public function get_look( array $settings ): CardLook {
		return new CardLook(
			CardLook::read( '' === $settings['color'] ? $this->brand->get_accent_color() : $settings['color'] ),
			$settings['corner'],
			$settings['shows_label'],
			$settings['shows_credit'],
			$settings['has_frame'],
			$settings['corner_text'],
			'end' === $settings['logo_place'],
			'above' === $settings['text_place'],
			'' === $settings['ground'] ? null : CardLook::read( $settings['ground'] )
		);
	}

	/**
	 * Saves a template.
	 *
	 * @param string               $key     Its key. Empty for a new one.
	 * @param array<string, mixed> $values  "name", "design", "settings" and "is_active".
	 * @param int                  $version What the person has seen.
	 * @param int                  $user_id Who it is.
	 * @return string Its key.
	 * @throws ActionException When there are too many.
	 */
	public function save( string $key, array $values, int $version, int $user_id ): string {
		$rows = $this->rows->find_all();
		foreach ( $rows as $row ) {
			if ( $key === $row['template_key'] ) {
				$this->rows->update( $row['id'], $values, $version );
				return $key;
			}
		}
		if ( count( $rows ) >= self::MOST ) {
			throw ActionException::invalid_input( array( 'name' => esc_html__( 'There are too many templates. Change one that you do not need.', 'pressylo' ) ) );
		}
		$key = '' === $key ? 'own-' . strtolower( wp_generate_password( 8, false ) ) : $key;
		$this->rows->insert( array( 'template_key' => $key ) + $values, $user_id );
		return $key;
	}
}
