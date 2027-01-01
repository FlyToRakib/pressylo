<?php
/**
 * Lets the server show readable addresses.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

use Pressylo\Platform\Http\HttpClient;
use Pressylo\Platform\Http\OutsideRequestException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A website whose addresses were only numbers has no rules for readable ones.
 * Without them the server answers "not found" for every page.
 */
final class ServerRules {

	/** Any address that is no file. WordPress answers it with the front page. */
	private const TEST_ADDRESS = '/pressylo-address-test/';

	private const MOST_SECONDS = 5;

	/**
	 * What is needed.
	 *
	 * @param HttpClient $client Opens the test address.
	 */
	public function __construct( private readonly HttpClient $client ) {
	}

	/**
	 * Writes the rules before the first readable address is used, and tries them.
	 *
	 * @return bool False when readable addresses would lead nowhere.
	 */
	public function prepare(): bool {
		if ( '' !== (string) get_option( 'permalink_structure' ) ) {
			return true;
		}
		$this->write();
		try {
			$answer = $this->client->request( 'own_website', 'GET', home_url( self::TEST_ADDRESS ), most_seconds: self::MOST_SECONDS, allows_own_network: true );
		} catch ( OutsideRequestException ) {
			// Not every server may ask itself. That says nothing about its addresses.
			return true;
		}
		return 404 !== $answer['status'];
	}

	/**
	 * Lets WordPress write its rules for Apache and IIS. Other servers have
	 * theirs in their own settings.
	 */
	private function write(): void {
		global $wp_rewrite;
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/misc.php';
		// WordPress writes rules only while readable addresses are on. Nothing is saved here.
		$pattern                         = $wp_rewrite->permalink_structure;
		$wp_rewrite->permalink_structure = AddressStyle::SectionNumberWords->get_pattern();
		save_mod_rewrite_rules();
		iis7_save_url_rewrite_rules();
		$wp_rewrite->permalink_structure = $pattern;
	}
}
