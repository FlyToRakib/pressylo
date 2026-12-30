<?php
/**
 * Small files of the Newsroom that are made here.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Newsroom;

use Pressylo\Platform\Brand\Brand;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Words of a language, the description for phones, the service worker and an
 * icon for a publication without one.
 */
final class NewsroomFiles {

	public const MANIFEST       = 'manifest';
	public const SERVICE_WORKER = 'service-worker';
	public const REQUEST_KEY    = 'request-key';
	public const ICON           = 'login/icon';

	/**
	 * What is needed.
	 *
	 * @param NewsroomAddress $address Where the Newsroom is.
	 * @param Brand           $brand   Name and color.
	 */
	public function __construct(
		private readonly NewsroomAddress $address,
		private readonly Brand $brand,
	) {
	}

	/**
	 * Sends a file.
	 *
	 * @param string $path Page that was asked for.
	 * @return bool False when this is no file.
	 */
	public function send( string $path ): bool {
		if ( 1 === preg_match( '~^login/words/([A-Za-z0-9_]+)$~D', $path, $found ) ) {
			// Nothing personal, and a new version has a new address.
			header( 'Cache-Control: public, max-age=31536000, immutable' );
			header_remove( 'Expires' );
			self::send_text( 'text/javascript', NewsroomTranslations::create_script( $found[1] ) );
			return true;
		}
		switch ( $path ) {
			case self::ICON:
				header( "Content-Security-Policy: default-src 'none'" );
				self::send_text( 'image/svg+xml', $this->draw_icon() );
				return true;
			case self::MANIFEST:
				self::send_text( 'application/manifest+json', (string) wp_json_encode( $this->describe_app(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
				return true;
			case self::SERVICE_WORKER:
				$this->send_service_worker();
				return true;
			case self::REQUEST_KEY:
				// Other websites can ask for this, but the browser never shows them the answer.
				$is_active = is_user_logged_in();
				self::send_text( 'application/json', (string) wp_json_encode( array( 'key' => $is_active ? wp_create_nonce( 'wp_rest' ) : '' ) ), $is_active ? 200 : 401 );
				return true;
		}
		return false;
	}

	/**
	 * Icon of the publication, or its first letter on its color.
	 *
	 * @param int $size Width in pixels.
	 */
	public function find_icon( int $size ): string {
		$url = $this->brand->get_picture_url( 'site_icon', $size );
		return '' === $url ? $this->address->get_url( self::ICON ) : $url;
	}

	/**
	 * Lets people put the Newsroom on the start screen of their phone.
	 *
	 * @return array<string, mixed>
	 */
	private function describe_app(): array {
		$name  = $this->brand->get_name();
		$icons = array();
		if ( '' === $this->brand->get_picture_url( 'site_icon' ) ) {
			$icons[] = array(
				'src'     => $this->address->get_url( self::ICON ),
				'sizes'   => 'any',
				'type'    => 'image/svg+xml',
				'purpose' => 'any',
			);
		} else {
			foreach ( array( 192, 512 ) as $size ) {
				$icons[] = array(
					'src'     => $this->find_icon( $size ),
					'sizes'   => "{$size}x{$size}",
					'purpose' => 'any',
				);
			}
		}
		return array(
			'id'               => $this->address->get_url(),
			'name'             => $name,
			'short_name'       => mb_substr( $name, 0, 12 ),
			'start_url'        => $this->address->get_url(),
			'scope'            => $this->address->get_url(),
			'display'          => 'standalone',
			'background_color' => '#f7f8fa',
			'theme_color'      => $this->brand->get_accent_color(),
			'lang'             => str_replace( '_', '-', get_locale() ),
			'dir'              => is_rtl() ? 'rtl' : 'ltr',
			'icons'            => $icons,
		);
	}

	/**
	 * The first letter of the name on the color of the publication.
	 */
	private function draw_icon(): string {
		return sprintf(
			'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><rect width="512" height="512" fill="%s"/><text x="256" y="256" dy=".35em" text-anchor="middle" font-family="system-ui,sans-serif" font-size="280" font-weight="700" fill="#fff">%s</text></svg>',
			esc_attr( $this->brand->get_accent_color() ),
			esc_html( $this->brand->get_initial() )
		);
	}

	/**
	 * The script that keeps the program files on the device and shows push
	 * messages.
	 */
	private function send_service_worker(): void {
		header( 'Service-Worker-Allowed: ' . untrailingslashit( (string) wp_parse_url( $this->address->get_url(), PHP_URL_PATH ) ) );
		$settings = array(
			'version'  => PRESSYLO_VERSION,
			'buildUrl' => plugins_url( 'build/', PRESSYLO_FILE ),
			'icon'     => $this->find_icon( 192 ),
			'offline'  => array(
				'title' => __( 'You are offline', 'pressylo' ),
				'text'  => __( 'Please check your internet connection, then open the page again. Work that was not sent yet is kept on this device.', 'pressylo' ),
				'retry' => __( 'Try again', 'pressylo' ),
			),
		);
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A file of this plugin.
		$script = (string) file_get_contents( dirname( PRESSYLO_FILE ) . '/assets/service-worker.js' );
		self::send_text( 'text/javascript', 'self.pressylo = ' . wp_json_encode( $settings, JSON_UNESCAPED_SLASHES ) . ";\n{$script}" );
	}

	/**
	 * Sends a text.
	 *
	 * @param string $type   Kind of file.
	 * @param string $text   The content.
	 * @param int    $status Status of the answer.
	 */
	private static function send_text( string $type, string $text, int $status = 200 ): void {
		status_header( $status );
		header( "Content-Type: {$type}; charset=utf-8" );
		header( 'X-Content-Type-Options: nosniff' );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON, JavaScript and one drawing, encoded where they are made.
		echo $text;
	}
}
