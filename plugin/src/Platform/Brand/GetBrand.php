<?php
/**
 * Shows the brand.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Brand;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * All parts of the brand and the colors that are worked out from it.
 */
final class GetBrand extends Action {

	/**
	 * What is needed.
	 *
	 * @param Brand $brand The brand.
	 */
	public function __construct( private readonly Brand $brand ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'platform.get_brand',
			__( 'Show the brand', 'pressylo' ),
			__( 'Shows name, logos, icons, color and watermark of the publication.', 'pressylo' ),
			ActionEffect::Read,
			'manage_settings',
			InputFields::describe( array() ),
			self::get_output_schema()
		);
	}

	/**
	 * Schema of the answer.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_output_schema(): array {
		$text     = array( 'type' => 'string' );
		$pictures = array();
		foreach ( array( 'logo', 'logo_dark', 'mark', 'site_icon', 'site_icon_dark', 'share_image' ) as $picture ) {
			$pictures[ $picture ] = InputFields::describe(
				array(
					'id'  => array( 'type' => 'integer' ),
					'url' => $text,
				)
			);
		}
		$colors = InputFields::describe(
			array(
				'accent'        => $text,
				'accent-hover'  => $text,
				'accent-text'   => $text,
				'accent-subtle' => $text,
			)
		);
		return InputFields::describe(
			array(
				'name'              => $text,
				'tagline'           => $text,
				'pictures'          => InputFields::describe( $pictures ),
				'accent_color'      => $text,
				'accent_color_dark' => $text,
				'watermark'         => InputFields::describe( UpdateBrand::get_watermark_fields() ),
				'palette'           => InputFields::describe(
					array(
						'light' => $colors,
						'dark'  => $colors,
					)
				),
			)
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Nothing.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array {
		return self::describe( $this->brand );
	}

	/**
	 * The brand as an answer.
	 *
	 * @param Brand $brand The brand.
	 * @return array<string, mixed>
	 */
	public static function describe( Brand $brand ): array {
		$stored   = $brand->read();
		$pictures = array();
		foreach ( $brand->get_picture_ids() as $picture => $id ) {
			$url                  = $id > 0 ? wp_get_attachment_image_url( $id, 'medium' ) : false;
			$pictures[ $picture ] = array(
				'id'  => $url ? $id : 0,
				'url' => (string) $url,
			);
		}
		return array(
			'name'              => wp_specialchars_decode( (string) get_option( 'blogname' ), ENT_QUOTES ),
			'tagline'           => wp_specialchars_decode( (string) get_option( 'blogdescription' ), ENT_QUOTES ),
			'pictures'          => $pictures,
			'accent_color'      => $stored['accent_color'],
			'accent_color_dark' => $stored['accent_color_dark'],
			'watermark'         => $stored['watermark'],
			'palette'           => AccentPalette::create( $stored['accent_color'], $stored['accent_color_dark'] ),
		);
	}
}
