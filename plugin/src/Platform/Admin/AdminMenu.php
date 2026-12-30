<?php
/**
 * Entry of Pressylo in the admin area.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Admin;

use Pressylo\Platform\Newsroom\NewsroomAddress;
use Pressylo\Platform\Setup\SetupProgress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only Welcome and Status. All work happens in the Newsroom.
 */
final class AdminMenu {

	public const SLUG        = 'pressylo';
	public const STATUS_SLUG = 'pressylo-status';
	public const CAPABILITY  = 'manage_options';

	/**
	 * What is needed.
	 *
	 * @param WelcomePage     $welcome First page.
	 * @param StatusPage      $status  How the website is doing.
	 * @param NewsroomAddress $address Where the Newsroom is.
	 * @param SetupProgress   $setup   Whether the setup is finished.
	 */
	public function __construct(
		private readonly WelcomePage $welcome,
		private readonly StatusPage $status,
		private readonly NewsroomAddress $address,
		private readonly SetupProgress $setup,
	) {
	}

	/**
	 * Adds the pages.
	 */
	public function register(): void {
		add_menu_page( 'Pressylo', 'Pressylo', self::CAPABILITY, self::SLUG, array( $this->welcome, 'render' ), self::get_icon(), 3 );
		add_submenu_page( self::SLUG, __( 'Welcome to Pressylo', 'pressylo' ), __( 'Welcome', 'pressylo' ), self::CAPABILITY, self::SLUG, array( $this->welcome, 'render' ) );
		add_submenu_page( self::SLUG, __( 'Pressylo status', 'pressylo' ), __( 'Status', 'pressylo' ), self::CAPABILITY, self::STATUS_SLUG, array( $this->status, 'render' ) );
		add_submenu_page( self::SLUG, __( 'Open the Newsroom', 'pressylo' ), __( 'Open the Newsroom', 'pressylo' ), self::CAPABILITY, $this->address->get_url() . '#' );
	}

	/**
	 * Adds a link in the list of plugins.
	 *
	 * @param array<int|string, string> $links Links of WordPress.
	 * @return array<int|string, string>
	 */
	public function add_plugin_link( array $links ): array {
		return array( 'newsroom' => '<a href="' . esc_url( $this->address->get_url() ) . '">' . esc_html__( 'Open the Newsroom', 'pressylo' ) . '</a>' ) + $links;
	}

	/**
	 * Shows the way right after the plugin was switched on, and only then.
	 */
	public function print_start_notice(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only shows a link.
		if ( ! isset( $_GET['activate'] ) || 'plugins' !== get_current_screen()?->id || ! current_user_can( self::CAPABILITY ) || $this->setup->read()['is_finished'] ) {
			return;
		}
		wp_admin_notice(
			sprintf(
				'%s <a href="%s">%s</a>',
				esc_html__( 'Pressylo is ready.', 'pressylo' ),
				esc_url( $this->address->get_url( 'setup' ) ),
				esc_html__( 'Set up your newspaper', 'pressylo' )
			),
			array(
				'type'        => 'success',
				'dismissible' => true,
			)
		);
	}

	/**
	 * A folded newspaper. WordPress gives it the color of the other entries.
	 */
	private static function get_icon(): string {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="#a7aaad" fill-rule="evenodd" d="M2 3h13v12.5a1.5 1.5 0 0 0 3 0V6h1v9.5A2.500 2.500 0 0 1 16.500 18H4a2 2 0 0 1-2-2zm2 2v4h9V5zm0 6v1.500h4V11zm5 0v1.500h4V11zm-5 3v1.500h4V14zm5 0v1.500h4V14z"/></svg>';
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- WordPress recolors only pictures in this form.
		return 'data:image/svg+xml;base64,' . base64_encode( $svg );
	}
}
