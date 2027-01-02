<?php
/**
 * The file that names who may sell our ads.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Http\SiteRoot;
use WP;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A real file on the server always wins.
 */
final class AdsTxt {

	private const OPTION = 'pressylo_ads_txt';

	/**
	 * What is needed.
	 *
	 * @param AdNetworks $networks Their lines are added by themselves.
	 */
	public function __construct( private readonly AdNetworks $networks ) {
	}

	/**
	 * What people wrote.
	 */
	public function get_own_text(): string {
		return (string) get_option( self::OPTION, '' );
	}

	/**
	 * Everything together.
	 */
	public function get_text(): string {
		$own = array_values( array_filter( array_map( trim( ... ), explode( "\n", $this->get_own_text() ) ), static fn( string $line ): bool => '' !== $line ) );
		return implode( "\n", array_unique( array( ...$this->networks->get_ads_txt_lines(), ...$own ) ) );
	}

	/**
	 * Saves what people wrote.
	 *
	 * @param string $text Lines.
	 * @throws ActionException When a line is wrong.
	 */
	public function save( string $text ): void {
		$lines = array_map( static fn( string $line ): string => trim( sanitize_text_field( $line ) ), explode( "\n", str_replace( "\r", '', $text ) ) );
		foreach ( $lines as $number => $line ) {
			if ( '' !== $line && 1 !== preg_match( '/^(?:#.*|[a-z0-9.-]+\\.[a-z]{2,}\\s*,\\s*[^,#]+,\\s*(?:DIRECT|RESELLER)\\s*(?:,\\s*[^,#\\s]+\\s*)?(?:#.*)?|(?:CONTACT|SUBDOMAIN|INVENTORYPARTNERDOMAIN|OWNERDOMAIN|MANAGERDOMAIN)=\\S.*)$/i', $line ) ) {
				/* translators: %d: number of a line. */
				throw ActionException::invalid_input( array( 'text' => esc_html( sprintf( __( 'Line %d is not right. It looks like: example.com, 12345, DIRECT', 'pressylo' ), $number + 1 ) ) ) );
			}
		}
		update_option( self::OPTION, trim( implode( "\n", $lines ) ), false );
	}

	/**
	 * Answers /ads.txt.
	 *
	 * @param WP $request The request.
	 */
	public function answer( WP $request ): void {
		if ( 'ads.txt' !== $request->request ) {
			return;
		}
		$text = $this->get_text();
		if ( '' === $text ) {
			return;
		}
		status_header( 200 );
		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'Cache-Control: public, max-age=3600' );
		header( 'X-Content-Type-Options: nosniff' );
		echo wp_strip_all_tags( $text ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain text, checked line by line when it was saved.
		exit;
	}

	/**
	 * What keeps networks from reading it.
	 *
	 * @return list<string>
	 */
	public function find_problems(): array {
		$needed = $this->networks->get_ads_txt_lines();
		if ( ! $needed ) {
			return array();
		}
		if ( '' !== trim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' ) ) {
			return array( __( 'WordPress is in a subfolder. Ad networks read ads.txt only at the beginning of the domain. Copy the text into a file there.', 'pressylo' ) );
		}
		$file = SiteRoot::get_path( 'ads.txt' );
		if ( ! is_file( $file ) ) {
			return '' === (string) get_option( 'permalink_structure' ) ? array( __( 'ads.txt cannot be read. Choose readable addresses under Settings, Permalinks.', 'pressylo' ) ) : array();
		}
		$text    = (string) file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A file on this server.
		$missing = array_filter( $needed, static fn( string $line ): bool => ! str_contains( str_replace( ' ', '', $text ), str_replace( ' ', '', $line ) ) );
		/* translators: %s: a line for the file ads.txt. */
		return array_values( array_map( static fn( string $line ): string => sprintf( __( 'There is a file ads.txt on the server without this line: %s', 'pressylo' ), $line ), $missing ) );
	}
}
