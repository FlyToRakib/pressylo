<?php
/**
 * First page of Pressylo in the admin area.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Admin;

use Pressylo\Platform\Newsroom\NewsroomAddress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Says where the work happens. It loads nothing from other websites.
 */
final class WelcomePage {

	/**
	 * What is needed.
	 *
	 * @param NewsroomAddress $address Where the Newsroom is.
	 */
	public function __construct( private readonly NewsroomAddress $address ) {
	}

	/**
	 * Prints the page.
	 */
	public function render(): void {
		$page = array(
			'newsroom_url' => $this->address->get_url(),
			'steps'        => array(
				array( __( 'Set up your newspaper', 'pressylo' ), __( 'Name, sections, look and more. Every step has a good answer ready.', 'pressylo' ), $this->address->get_url( 'setup' ) ),
				array( __( 'Set your brand', 'pressylo' ), __( 'Name, logo and color. The website, emails and the Newsroom use them.', 'pressylo' ), $this->address->get_url( 'settings/brand' ) ),
				array( __( 'Invite your team', 'pressylo' ), __( 'Give everybody the role that fits, from reporter to editor-in-chief.', 'pressylo' ), $this->address->get_url( 'people' ) ),
				array( __( 'Check your emails', 'pressylo' ), __( 'Send yourself a test, so invitations and codes arrive.', 'pressylo' ), $this->address->get_url( 'settings/email' ) ),
			),
			'status_url'   => admin_url( 'admin.php?page=' . AdminMenu::STATUS_SLUG ),
		);
		require dirname( PRESSYLO_FILE ) . '/templates/welcome.php';
	}
}
