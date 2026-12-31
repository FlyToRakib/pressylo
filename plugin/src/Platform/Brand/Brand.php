<?php
/**
 * Name, pictures and color of the publication.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Brand;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The only place that knows how the newspaper looks: Newsroom, sign-in page,
 * emails, photocards and the theme ask here. Name, logo and site icon are
 * WordPress's own settings, so they exist once.
 */
final class Brand {

	public const STANDARD_COLOR = '#b80000';

	/**
	 * Pictures that are kept here, by their field.
	 */
	public const PICTURES = array( 'logo_dark_id', 'mark_id', 'site_icon_dark_id', 'share_image_id' );

	/**
	 * Watermark that is switched off.
	 */
	public const STANDARD_WATERMARK = array(
		'kind'             => 'off',
		'corner'           => 'bottom_right',
		'size'             => 'medium',
		'strength'         => 60,
		'is_on_own_photos' => false,
	);

	private const OPTION = 'pressylo_brand';

	/**
	 * Name of the publication.
	 */
	public function get_name(): string {
		$name = trim( wp_specialchars_decode( (string) get_option( 'blogname' ), ENT_QUOTES ) );
		return '' === $name ? (string) wp_parse_url( home_url(), PHP_URL_HOST ) : $name;
	}

	/**
	 * First letter of the name, for places without an icon.
	 */
	public function get_initial(): string {
		return 1 === preg_match( '/[\p{L}\p{N}]\p{M}*/u', $this->get_name(), $found ) ? mb_strtoupper( $found[0] ) : 'N';
	}

	/**
	 * Color of buttons and links.
	 */
	public function get_accent_color(): string {
		return $this->read()['accent_color'];
	}

	/**
	 * The same color for text on dark pages.
	 */
	public function get_accent_color_dark(): string {
		$chosen = $this->read()['accent_color_dark'];
		return '' === $chosen ? AccentPalette::create( $this->get_accent_color() )['dark']['accent-text'] : $chosen;
	}

	/**
	 * How the watermark looks.
	 *
	 * @return array{kind: string, corner: string, size: string, strength: int, is_on_own_photos: bool}
	 */
	public function get_watermark(): array {
		return $this->read()['watermark'];
	}

	/**
	 * Address of a picture.
	 *
	 * @param string $picture "logo", "logo_dark", "mark", "site_icon", "site_icon_dark" or "share_image".
	 * @param int    $size    Wanted width in pixels, or 0 for the original.
	 * @return string Empty when there is none.
	 */
	public function get_picture_url( string $picture, int $size = 0 ): string {
		$id = $this->get_picture_ids()[ $picture ] ?? 0;
		if ( 0 === $id && in_array( $picture, array( 'mark', 'site_icon_dark' ), true ) ) {
			$id = $this->get_picture_ids()['site_icon'];
		}
		$url = $id > 0 ? wp_get_attachment_image_url( $id, $size > 0 ? array( $size, $size ) : 'full' ) : false;
		return is_string( $url ) ? $url : '';
	}

	/**
	 * The first letter of the name on the color of the publication, as SVG. It
	 * stands where no icon was chosen.
	 */
	public function draw_icon(): string {
		return sprintf(
			'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><rect width="512" height="512" fill="%s"/><text x="256" y="256" dy=".35em" text-anchor="middle" font-family="system-ui,sans-serif" font-size="280" font-weight="700" fill="#fff">%s</text></svg>',
			esc_attr( $this->get_accent_color() ),
			esc_html( $this->get_initial() )
		);
	}

	/**
	 * The same as an address, so no page has to ask for one more file.
	 */
	public function get_drawn_icon_url(): string {
		return 'data:image/svg+xml,' . rawurlencode( $this->draw_icon() );
	}

	/**
	 * Gives the tab of the browser an icon when the website has none.
	 */
	public function show_drawn_icon(): void {
		if ( ! has_site_icon() ) {
			echo '<link rel="icon" type="image/svg+xml" href="' . esc_attr( $this->get_drawn_icon_url() ) . '" />' . "\n";
		}
	}

	/**
	 * The icon for tabs of dark browsers stands behind the others, so they take it.
	 *
	 * @param array<mixed> $tags Lines of WordPress for the head of a page.
	 * @return array<mixed>
	 */
	public function add_dark_icon( array $tags ): array {
		if ( $tags && $this->read()['site_icon_dark_id'] > 0 ) {
			$tags[] = '<link rel="icon" href="' . esc_url( $this->get_picture_url( 'site_icon_dark', 192 ) ) . '" sizes="192x192" media="(prefers-color-scheme: dark)" />';
		}
		return $tags;
	}

	/**
	 * Media ids of all pictures. 0 for none.
	 *
	 * @return array{logo: int, logo_dark: int, mark: int, site_icon: int, site_icon_dark: int, share_image: int}
	 */
	public function get_picture_ids(): array {
		$stored = $this->read();
		return array(
			'logo'           => (int) get_theme_mod( 'custom_logo', 0 ),
			'logo_dark'      => $stored['logo_dark_id'],
			'mark'           => $stored['mark_id'],
			'site_icon'      => (int) get_option( 'site_icon', 0 ),
			'site_icon_dark' => $stored['site_icon_dark_id'],
			'share_image'    => $stored['share_image_id'],
		);
	}

	/**
	 * Everything that is kept here.
	 *
	 * @return array{logo_dark_id: int, mark_id: int, site_icon_dark_id: int, share_image_id: int, accent_color: string, accent_color_dark: string, watermark: array{kind: string, corner: string, size: string, strength: int, is_on_own_photos: bool}}
	 */
	public function read(): array {
		$stored    = get_option( self::OPTION, array() );
		$stored    = is_array( $stored ) ? $stored : array();
		$watermark = is_array( $stored['watermark'] ?? null ) ? $stored['watermark'] : array();
		return array(
			'logo_dark_id'      => (int) ( $stored['logo_dark_id'] ?? 0 ),
			'mark_id'           => (int) ( $stored['mark_id'] ?? 0 ),
			'site_icon_dark_id' => (int) ( $stored['site_icon_dark_id'] ?? 0 ),
			'share_image_id'    => (int) ( $stored['share_image_id'] ?? 0 ),
			'accent_color'      => (string) ( $stored['accent_color'] ?? self::STANDARD_COLOR ),
			'accent_color_dark' => (string) ( $stored['accent_color_dark'] ?? '' ),
			'watermark'         => array(
				'kind'             => (string) ( $watermark['kind'] ?? self::STANDARD_WATERMARK['kind'] ),
				'corner'           => (string) ( $watermark['corner'] ?? self::STANDARD_WATERMARK['corner'] ),
				'size'             => (string) ( $watermark['size'] ?? self::STANDARD_WATERMARK['size'] ),
				'strength'         => (int) ( $watermark['strength'] ?? self::STANDARD_WATERMARK['strength'] ),
				'is_on_own_photos' => true === ( $watermark['is_on_own_photos'] ?? false ),
			),
		);
	}

	/**
	 * Saves checked values. Each page of the website needs them, so WordPress
	 * loads them at once with its other settings.
	 *
	 * @param array<string, mixed> $changes New values.
	 */
	public function save( array $changes ): void {
		update_option( self::OPTION, array_intersect_key( $changes, $this->read() ) + $this->read(), true );
	}

	/**
	 * WordPress keeps the logo with the theme. A new theme without a logo gets
	 * the one of the theme before.
	 *
	 * @param string    $old_name  Name of the theme before.
	 * @param \WP_Theme $old_theme The theme before.
	 */
	public static function keep_logo( string $old_name, \WP_Theme $old_theme ): void {
		$settings = get_option( 'theme_mods_' . $old_theme->get_stylesheet() );
		$logo_id  = is_array( $settings ) ? (int) ( $settings['custom_logo'] ?? 0 ) : 0;
		if ( $logo_id > 0 && ! get_theme_mod( 'custom_logo' ) ) {
			set_theme_mod( 'custom_logo', $logo_id );
		}
	}
}
