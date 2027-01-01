<?php
/**
 * "Get notifications" and the bell beside "Follow".
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\WebPush;

use Pressylo\Modules\Taxonomy\Terms;
use Pressylo\Platform\Brand\Brand;
use Pressylo\Platform\Push\PushKey;
use Pressylo\Platform\Rest\ActionRoutes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The browser asks only after somebody has pressed one of them. The page is
 * the same for everybody, so a script shows what this device has chosen.
 */
final class PushButtons {

	/**
	 * So many topics can be chosen in the window. Every other has a bell on its page.
	 */
	private const TOPICS = 12;

	private const HANDLE = 'pressylo_push';
	private const FILE   = 'pressylo-push';

	/**
	 * What is needed.
	 *
	 * @param PushKey $key   Key that browsers want.
	 * @param Brand   $brand Name and icon.
	 */
	public function __construct(
		private readonly PushKey $key,
		private readonly Brand $brand,
	) {
	}

	/**
	 * Connects it with WordPress and the theme.
	 */
	public function start(): void {
		add_action( 'pressylo_push_button', $this->print_button( ... ) );
		add_action( 'pressylo_reader_messages_panel', $this->print_choice( ... ), 20, 0 );
		add_action( 'pressylo_follow_button', fn( mixed $type, mixed $id ) => $this->print_bell( (string) $type, (int) $id ), 20, 2 );
		add_action( 'wp_head', $this->print_manifest_link( ... ) );
		// Before WordPress looks for a page.
		add_action( 'parse_request', $this->answer( ... ) );
	}

	/**
	 * Prints "Get notifications" with its choices.
	 */
	private function print_button(): void {
		if ( wp_script_is( self::HANDLE ) && did_action( 'pressylo_push_button' ) > 1 ) {
			// Its window is there already.
			printf( '<button type="button" class="pressylo-mark" data-pressylo-push hidden><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9a6 6 0 0 1 12 0c0 6 2.5 7 2.5 7h-17S6 15 6 9M10 20a2 2 0 0 0 4 0"/></svg><span>%s</span></button>', esc_html__( 'Get notifications', 'pressylo' ) );
			return;
		}
		$sections = get_terms(
			array(
				'taxonomy'   => Terms::SECTION,
				'parent'     => 0,
				'hide_empty' => true,
				'number'     => 30,
			)
		);
		$topics   = get_terms(
			array(
				'taxonomy'   => Terms::TOPIC,
				'orderby'    => 'count',
				'order'      => 'DESC',
				'hide_empty' => true,
				'number'     => self::TOPICS,
			)
		);
		$this->enqueue();
		require dirname( PRESSYLO_FILE ) . '/templates/push.php';
	}

	/**
	 * The same window from the account, beside the other choices about messages.
	 */
	private function print_choice(): void {
		echo '<section class="pressylo-push-part" hidden><h2>' . esc_html__( 'On this device', 'pressylo' ) . '</h2><p>' . esc_html__( 'Push messages about breaking news, sections and topics.', 'pressylo' ) . '</p>';
		do_action( 'pressylo_push_button' );
		echo '</section>';
	}

	/**
	 * Prints the bell.
	 *
	 * @param string $type "section", "topic" or "author".
	 * @param int    $id   Its number.
	 */
	private function print_bell( string $type, int $id ): void {
		if ( $id < 1 || ! in_array( $type, SubscribeToPush::TYPES, true ) ) {
			return;
		}
		$this->enqueue();
		printf(
			'<button type="button" class="pressylo-mark pressylo-bell is-waiting" data-pressylo-bell="%1$s" data-id="%2$d" aria-pressed="false"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9a6 6 0 0 1 12 0c0 6 2.5 7 2.5 7h-17S6 15 6 9M10 20a2 2 0 0 0 4 0"/></svg><span class="screen-reader-text">%3$s</span></button>',
			esc_attr( $type ),
			absint( $id ),
			esc_html__( 'Push messages on this device', 'pressylo' )
		);
	}

	/**
	 * Loads the script.
	 */
	private function enqueue(): void {
		if ( wp_script_is( self::HANDLE ) ) {
			return;
		}
		wp_enqueue_style( 'pressylo_reader_marks', plugins_url( 'assets/reader.css', PRESSYLO_FILE ), array(), PRESSYLO_VERSION );
		wp_enqueue_script(
			self::HANDLE,
			plugins_url( 'assets/push.js', PRESSYLO_FILE ),
			array(),
			PRESSYLO_VERSION,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
		$data = array(
			'key'     => $this->key->get_public(),
			'worker'  => add_query_arg( self::FILE, 'worker', home_url( '/' ) ),
			'scope'   => (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ) . 'pressylo-push/',
			'actions' => rest_url( ActionRoutes::REST_NAMESPACE . '/web-push/' ),
			'words'   => array(
				'button'  => __( 'Notifications on', 'pressylo' ),
				'on'      => __( 'Push messages are on.', 'pressylo' ),
				'off'     => __( 'Push messages are off.', 'pressylo' ),
				'blocked' => __( 'Your browser does not allow messages of this website. You can change it in the settings of the browser, beside the address.', 'pressylo' ),
				'iphone'  => __( 'An iPhone or iPad can do this only from its Home Screen:', 'pressylo' ),
				'failed'  => __( 'This did not work. Please try again.', 'pressylo' ),
			),
		);
		wp_add_inline_script( self::HANDLE, 'window.pressyloPush=' . wp_json_encode( $data, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . ';', 'before' );
	}

	/**
	 * A phone of Apple needs it to put the website on the start screen.
	 */
	private function print_manifest_link(): void {
		$has_other = class_exists( 'WP_Web_App_Manifest' ) || defined( 'SUPERPWA_VERSION' );
		/**
		 * Whether a link to our small web app manifest is printed. Return false
		 * when another plugin has one.
		 *
		 * @since 1.0.0
		 *
		 * @param bool $is_printed Yes or no.
		 */
		if ( apply_filters( 'pressylo_prints_web_app_manifest', ! $has_other ) ) {
			printf( '<link rel="manifest" href="%s">' . "\n", esc_url( add_query_arg( self::FILE, 'manifest', home_url( '/' ) ) ) );
		}
	}

	/**
	 * Sends the service worker or the manifest.
	 */
	private function answer(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Two public files, the same for everybody.
		$file = isset( $_GET[ self::FILE ] ) && is_string( $_GET[ self::FILE ] ) ? sanitize_key( $_GET[ self::FILE ] ) : '';
		if ( ! in_array( $file, array( 'worker', 'manifest' ), true ) ) {
			return;
		}
		status_header( 200 );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Cache-Control: public, max-age=3600' );
		header( 'X-Robots-Tag: noindex' );
		if ( 'worker' === $file ) {
			header( 'Content-Type: text/javascript; charset=utf-8' );
			readfile( dirname( PRESSYLO_FILE ) . '/assets/push-worker.js' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- A file of this plugin.
			exit;
		}
		header( 'Content-Type: application/manifest+json; charset=utf-8' );
		echo wp_json_encode( $this->describe_app(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		exit;
	}

	/**
	 * The website as an app.
	 *
	 * @return array<string, mixed>
	 */
	private function describe_app(): array {
		$name  = $this->brand->get_name();
		$icons = array();
		foreach ( array( 192, 512 ) as $size ) {
			$url = $this->brand->get_picture_url( 'site_icon', $size );
			if ( '' !== $url ) {
				$icons[] = array(
					'src'   => $url,
					'sizes' => "{$size}x{$size}",
				);
			}
		}
		if ( ! $icons ) {
			$icons[] = array(
				'src'   => $this->brand->get_drawn_icon_url(),
				'sizes' => 'any',
				'type'  => 'image/svg+xml',
			);
		}
		return array(
			'id'               => home_url( '/' ),
			'name'             => $name,
			'short_name'       => mb_substr( $name, 0, 12 ),
			'start_url'        => home_url( '/' ),
			'scope'            => home_url( '/' ),
			'display'          => 'standalone',
			'background_color' => '#ffffff',
			'theme_color'      => $this->brand->get_accent_color(),
			'lang'             => str_replace( '_', '-', get_locale() ),
			'dir'              => is_rtl() ? 'rtl' : 'ltr',
			'icons'            => $icons,
		);
	}
}
