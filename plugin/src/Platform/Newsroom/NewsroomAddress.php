<?php
/**
 * Where the Newsroom opens.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Newsroom;

use Pressylo\Core\Installation;
use Pressylo\Platform\Http\SiteRoot;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Newsroom has one address, "/newsroom" at first. It is read from the address
 * of the request and not from the rewrite rules of WordPress: so nothing has to
 * be rebuilt when it changes, and no other plugin can lose its own rules.
 * Websites without nice addresses use "/?pressylo=newsroom".
 */
final class NewsroomAddress {

	public const STANDARD_BASE = 'newsroom';

	/**
	 * Name of the parameter on websites without nice addresses.
	 */
	public const PARAMETER = 'pressylo';

	private const RESERVED_BASES = array( 'admin', 'attachment', 'author', 'category', 'comments', 'dashboard', 'embed', 'feed', 'login', 'page', 'robots', 'search', 'sitemap', 'tag', 'trackback', 'wp-admin', 'wp-content', 'wp-includes', 'wp-json', 'az' );

	private const OTHER_BASES = array( 'pressylo-newsroom', 'pressylo-desk', 'pressylo-app' );

	/**
	 * What is needed.
	 *
	 * @param Installation $installation Holds the address. WordPress loads it with every page.
	 */
	public function __construct( private readonly Installation $installation ) {
	}

	/**
	 * The first part of the address.
	 */
	public function get_base(): string {
		return $this->installation->get_newsroom_bases()[0] ?? self::STANDARD_BASE;
	}

	/**
	 * Address of a page of the Newsroom.
	 *
	 * @param string $path  Page, e.g. "login/reset-password".
	 * @param string $token Secret of the link. Behind "#", which browsers never send to a server.
	 */
	public function get_url( string $path = '', string $token = '' ): string {
		$path = trim( $path, '/' );
		if ( self::has_nice_addresses() ) {
			$url = home_url( '/' . $this->get_base() . ( '' === $path ? '' : "/{$path}" ) );
		} else {
			// The sign-in pages are answered by the server, all others live behind "#".
			$is_sign_in = 1 === preg_match( '~^login(/|$)~', $path );
			$url        = add_query_arg( self::PARAMETER, $this->get_base() . ( $is_sign_in ? "/{$path}" : '' ), home_url( '/' ) );
			if ( ! $is_sign_in && '' !== $path ) {
				$url .= "#/{$path}";
			}
		}
		return '' === $token ? $url : "{$url}#token={$token}";
	}

	/**
	 * Whether WordPress writes addresses without parameters.
	 */
	public static function has_nice_addresses(): bool {
		return '' !== (string) get_option( 'permalink_structure' );
	}

	/**
	 * Page of the Newsroom that this request asks for. Null when it asks for
	 * something else.
	 *
	 * @return array{base: string, path: string}|null
	 */
	public function read_request(): ?array {
		$parts = explode( '/', self::read_path(), 2 );
		return in_array( $parts[0], $this->get_all_bases(), true ) ? array(
			'base' => $parts[0],
			'path' => (string) preg_replace( '~[^A-Za-z0-9/_.\-]~', '', $parts[1] ?? '' ),
		) : null;
	}

	/**
	 * Path of this request inside the website, or what our parameter says.
	 *
	 * @return string Without "/" at both ends. Empty for the home page and for other websites on the same server.
	 */
	public static function read_path(): string {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only tells which page is wanted.
		if ( isset( $_GET[ self::PARAMETER ] ) && is_string( $_GET[ self::PARAMETER ] ) ) {
			return trim( sanitize_text_field( wp_unslash( $_GET[ self::PARAMETER ] ) ), '/' );
		}
		// phpcs:enable
		$address = isset( $_SERVER['REQUEST_URI'] ) && is_string( $_SERVER['REQUEST_URI'] ) ? sanitize_url( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$path    = rawurldecode( (string) wp_parse_url( $address, PHP_URL_PATH ) );
		$home    = rtrim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' );
		if ( '' !== $home ) {
			if ( ! str_starts_with( $path, "{$home}/" ) ) {
				return '';
			}
			$path = substr( $path, strlen( $home ) );
		}
		return trim( (string) preg_replace( '~^/index\.php(?=/|$)~', '', $path ), '/' );
	}

	/**
	 * Why an address cannot be used.
	 *
	 * @param string $base First part of the address.
	 * @return string Empty when it is free.
	 */
	public function find_conflict( string $base ): string {
		if ( 1 !== preg_match( '/^[a-z][a-z0-9-]{1,39}$/D', $base ) ) {
			return __( 'Use 2 to 40 small letters, numbers and dashes. Begin with a letter.', 'pressylo' );
		}
		if ( in_array( $base, self::RESERVED_BASES, true ) ) {
			return __( 'WordPress needs this address itself.', 'pressylo' );
		}
		$page = get_page_by_path( $base, OBJECT, array( 'page', 'post' ) );
		if ( $page ) {
			/* translators: %s: title of a page. */
			return sprintf( __( 'The page "%s" of your website uses this address.', 'pressylo' ), get_the_title( $page ) );
		}
		return file_exists( SiteRoot::get_path( $base ) ) ? __( 'There is a folder with this name on the server.', 'pressylo' ) : '';
	}

	/**
	 * Moves the Newsroom. Links to the old address keep working.
	 *
	 * @param string $base A free address.
	 */
	public function change_base( string $base ): void {
		$this->installation->save_newsroom_bases( array_slice( array_values( array_unique( array( $base, ...$this->get_all_bases() ) ) ), 0, 5 ) );
	}

	/**
	 * Chooses an address when Pressylo is installed. A page of the website is
	 * never hidden.
	 */
	public function choose_free_base(): void {
		if ( $this->installation->get_newsroom_bases() ) {
			return;
		}
		foreach ( array( self::STANDARD_BASE, ...self::OTHER_BASES ) as $base ) {
			if ( '' === $this->find_conflict( $base ) ) {
				$this->installation->save_newsroom_bases( array( $base ) );
				return;
			}
		}
		$this->installation->save_newsroom_bases( array( 'pressylo-' . strtolower( wp_generate_password( 6, false ) ) ) );
	}

	/**
	 * Keeps new pages of the website away from the address of the Newsroom.
	 *
	 * @param string $slug      What WordPress has chosen.
	 * @param string $post_type Kind of page.
	 * @param int    $parent_id Page above it.
	 */
	public function keep_address_free( string $slug, string $post_type, int $parent_id ): string {
		return 0 === $parent_id && 'attachment' !== $post_type && in_array( $slug, $this->get_all_bases(), true ) ? "{$slug}-2" : $slug;
	}

	/**
	 * The address and all earlier ones.
	 *
	 * @return non-empty-list<string>
	 */
	public function get_all_bases(): array {
		$bases = $this->installation->get_newsroom_bases();
		return $bases ? $bases : array( self::STANDARD_BASE );
	}
}
