<?php
/**
 * Changes the brand.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Brand;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Name, logo and site icon go into WordPress's own settings, all else into ours.
 */
final class UpdateBrand extends Action {

	private const ICON_SIZE = 512;

	/**
	 * SVG is missing on purpose: it can hold scripts.
	 */
	private const PICTURE_TYPES = array( 'image/png', 'image/jpeg', 'image/webp' );

	/**
	 * What is needed.
	 *
	 * @param Brand $brand The brand.
	 */
	public function __construct( private readonly Brand $brand ) {
	}

	/**
	 * Fields of the watermark.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_watermark_fields(): array {
		return array(
			'kind'             => InputFields::choice( array( 'off', 'logo', 'text' ) ),
			'corner'           => InputFields::choice( array( 'top_left', 'top_right', 'bottom_left', 'bottom_right' ) ),
			'size'             => InputFields::choice( array( 'small', 'medium', 'large' ) ),
			'strength'         => array(
				'type'    => 'integer',
				'minimum' => 10,
				'maximum' => 100,
			),
			'is_on_own_photos' => array( 'type' => 'boolean' ),
		);
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		$picture = array(
			'type'    => 'integer',
			'minimum' => 0,
		);
		$color   = array(
			'type'      => 'string',
			'pattern'   => '^(#[0-9A-Fa-f]{6})?$',
			'maxLength' => 7,
		);
		$text    = static fn( int $most, int $least ): array => array(
			'type'      => 'string',
			'minLength' => $least,
			'maxLength' => $most,
		);
		return new ActionDefinition(
			'platform.update_brand',
			__( 'Change the brand', 'pressylo' ),
			__( 'Changes name, logos, icons, color or watermark. What is not sent stays as it is. A picture is a media id, 0 removes it.', 'pressylo' ),
			ActionEffect::Write,
			'manage_settings',
			array(
				'minProperties' => 1,
			) + InputFields::describe(
				array(
					'name'              => $text( 100, 1 ),
					'tagline'           => $text( 200, 0 ),
					'logo_id'           => $picture,
					'logo_dark_id'      => $picture,
					'mark_id'           => $picture,
					'site_icon_id'      => $picture,
					'site_icon_dark_id' => $picture,
					'share_image_id'    => $picture,
					'accent_color'      => $color,
					'accent_color_dark' => $color,
					'watermark'         => InputFields::describe( self::get_watermark_fields() ),
				),
				array()
			),
			GetBrand::get_output_schema(),
			AuditGroup::Administration,
			is_interactive_only: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When a picture or color cannot be used.
	 */
	public function run( array $input, ActionContext $context ): array {
		$problems = array();
		foreach ( $input as $field => $value ) {
			if ( str_ends_with( $field, '_id' ) && $value > 0 ) {
				$problems[ $field ] = self::find_picture_problem( $value, str_starts_with( $field, 'site_icon' ) || 'mark_id' === $field );
			}
		}
		if ( isset( $input['accent_color'] ) ) {
			$input['accent_color']    = strtolower( '' === $input['accent_color'] ? Brand::STANDARD_COLOR : $input['accent_color'] );
			$problems['accent_color'] = self::find_color_problem( $input['accent_color'], AccentPalette::create( $input['accent_color'] )['light']['accent'] );
		}
		if ( isset( $input['accent_color_dark'] ) && '' !== $input['accent_color_dark'] ) {
			$input['accent_color_dark']    = strtolower( $input['accent_color_dark'] );
			$problems['accent_color_dark'] = self::find_color_problem( $input['accent_color_dark'], AccentPalette::create( $input['accent_color_dark'] )['dark']['accent-text'] );
		}
		$problems = array_filter( $problems );
		if ( $problems ) {
			throw ActionException::invalid_input( $problems ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Encoded by REST.
		}

		$before = $this->describe_values();
		$this->save( $input );
		$change = RecordChange::create( 'brand', 0, __( 'Brand', 'pressylo' ), $before, $this->describe_values() );
		if ( $change->changes ) {
			$context->record_change( $change );
		}
		return GetBrand::describe( $this->brand );
	}

	/**
	 * Writes each value to its place.
	 *
	 * @param array<string, mixed> $input Checked input.
	 */
	private function save( array $input ): void {
		foreach ( array(
			'name'    => 'blogname',
			'tagline' => 'blogdescription',
		) as $field => $option ) {
			if ( isset( $input[ $field ] ) ) {
				update_option( $option, sanitize_text_field( $input[ $field ] ) );
			}
		}
		if ( isset( $input['site_icon_id'] ) ) {
			update_option( 'site_icon', $input['site_icon_id'] );
		}
		if ( isset( $input['logo_id'] ) ) {
			$input['logo_id'] > 0 ? set_theme_mod( 'custom_logo', $input['logo_id'] ) : remove_theme_mod( 'custom_logo' );
		}
		$this->brand->save( $input );
	}

	/**
	 * Values for the audit log.
	 *
	 * @return array<string, mixed>
	 */
	private function describe_values(): array {
		return array(
			'name'    => (string) get_option( 'blogname' ),
			'tagline' => (string) get_option( 'blogdescription' ),
			'logo'    => $this->brand->get_picture_ids()['logo'],
			'icon'    => $this->brand->get_picture_ids()['site_icon'],
		) + $this->brand->read();
	}

	/**
	 * Why a picture cannot be used.
	 *
	 * @param int  $id      Media id.
	 * @param bool $is_icon Whether it must be large and square.
	 * @return string Empty when it is fine.
	 */
	private static function find_picture_problem( int $id, bool $is_icon ): string {
		if ( ! in_array( get_post_mime_type( $id ), self::PICTURE_TYPES, true ) ) {
			return __( 'Please choose a PNG, JPEG or WebP picture.', 'pressylo' );
		}
		$details = wp_get_attachment_metadata( $id );
		$width   = (int) ( $details['width'] ?? 0 );
		$height  = (int) ( $details['height'] ?? 0 );
		return $is_icon && ( $width < self::ICON_SIZE || $width !== $height ) ? __( 'This picture must be square and at least 512 pixels wide.', 'pressylo' ) : '';
	}

	/**
	 * Why a color cannot be used.
	 *
	 * @param string $color    Wanted color.
	 * @param string $readable The nearest one that can be read.
	 * @return string Empty when it is fine.
	 */
	private static function find_color_problem( string $color, string $readable ): string {
		/* translators: %s: a color such as #b80000. */
		return $color === $readable ? '' : sprintf( __( 'Text in this color could not be read. The nearest good color is %s.', 'pressylo' ), $readable );
	}
}
