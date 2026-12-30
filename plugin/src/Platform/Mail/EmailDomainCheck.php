<?php
/**
 * Checks whether mail servers will trust the publication.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Mail;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Looks at three public entries of the domain. Nothing is sent anywhere.
 */
final class EmailDomainCheck {

	/**
	 * Names under which providers usually keep the key of the signature.
	 */
	private const COMMON_SELECTORS = array( 'default', 'google', 'selector1', 'selector2', 'k1', 's1', 's2', 'mail', 'dkim', 'zoho', 'zmail' );

	/**
	 * Looks at a domain.
	 *
	 * @param string $domain   E.g. "example.org".
	 * @param string $selector Name of the signature, or empty.
	 * @return list<array{check: string, state: string, text: string}>
	 */
	public function check( string $domain, string $selector ): array {
		$has_key = false;
		/**
		 * Filters the names under which the key of the signature is looked for.
		 *
		 * @param list<string> $selectors Names.
		 */
		$selectors = '' === $selector ? (array) apply_filters( 'pressylo_email_dkim_selectors', self::COMMON_SELECTORS ) : array( $selector );
		foreach ( array_filter( $selectors, is_string( ... ) ) as $name ) {
			$has_key = $has_key || 1 === preg_match( '/\bp=[A-Za-z0-9+\/]{20}/', implode( ' ', self::read_texts( "{$name}._domainkey.{$domain}" ) ) );
		}
		return array(
			array( 'check' => 'SPF' ) + self::judge_spf( self::read_texts( $domain ) ),
			array( 'check' => 'DKIM' ) + self::judge_dkim( $has_key ),
			array( 'check' => 'DMARC' ) + self::judge_dmarc( self::read_texts( "_dmarc.{$domain}" ) ),
		);
	}

	/**
	 * Who may send for the domain.
	 *
	 * @param list<string> $texts Entries of the domain.
	 * @return array{state: string, text: string}
	 */
	public static function judge_spf( array $texts ): array {
		$records = array_values( array_filter( $texts, static fn( string $text ): bool => 1 === preg_match( '/^v=spf1(\s|$)/i', $text ) ) );
		if ( ! $records ) {
			return self::create_result( 'bad', __( 'There is no SPF entry. Many mail servers will put your emails into spam. Your email provider tells you the right entry.', 'pressylo' ) );
		}
		if ( count( $records ) > 1 ) {
			return self::create_result( 'bad', __( 'There are two SPF entries. Only one is allowed, so put them together into one.', 'pressylo' ) );
		}
		if ( 1 === preg_match( '/\s\+?all\b/i', $records[0] ) ) {
			return self::create_result( 'bad', __( 'The SPF entry allows everybody to send in your name. It must end with "~all" or "-all".', 'pressylo' ) );
		}
		if ( 1 !== preg_match( '/\s([~-]all|redirect=\S+)\s*$/i', $records[0] ) ) {
			return self::create_result( 'warning', __( 'The SPF entry should end with "~all" or "-all".', 'pressylo' ) );
		}
		return self::create_result( 'good', __( 'The SPF entry is right. Make sure that it names the server you send with.', 'pressylo' ) );
	}

	/**
	 * What happens with forged emails.
	 *
	 * @param list<string> $texts Entries.
	 * @return array{state: string, text: string}
	 */
	public static function judge_dmarc( array $texts ): array {
		foreach ( $texts as $text ) {
			if ( 1 === preg_match( '/^v=DMARC1\s*;.*\bp\s*=\s*(none|quarantine|reject)/i', $text, $found ) ) {
				return 'none' === strtolower( $found[1] )
					? self::create_result( 'good', __( 'There is a DMARC entry. It only watches. Later you can let it refuse forged emails.', 'pressylo' ) )
					: self::create_result( 'good', __( 'There is a DMARC entry, and forged emails are stopped.', 'pressylo' ) );
			}
		}
		return self::create_result( 'warning', __( 'There is no DMARC entry. Large mail providers ask for one. "v=DMARC1; p=none" is a good beginning.', 'pressylo' ) );
	}

	/**
	 * Whether emails are signed.
	 *
	 * @param bool $has_key Whether a key was found.
	 * @return array{state: string, text: string}
	 */
	private static function judge_dkim( bool $has_key ): array {
		return $has_key
			? self::create_result( 'good', __( 'A key for the signature was found.', 'pressylo' ) )
			: self::create_result( 'warning', __( 'No key for the signature was found under the usual names. If your provider told you a name (selector), enter it.', 'pressylo' ) );
	}

	/**
	 * One line of the result.
	 *
	 * @param string $state "good", "warning" or "bad".
	 * @param string $text  Words.
	 * @return array{state: string, text: string}
	 */
	private static function create_result( string $state, string $text ): array {
		return array(
			'state' => $state,
			'text'  => $text,
		);
	}

	/**
	 * Text entries of a name.
	 *
	 * @param string $name Name in the DNS.
	 * @return list<string>
	 */
	private static function read_texts( string $name ): array {
		// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Gives a warning when the name server does not answer.
		$records = @dns_get_record( $name, DNS_TXT );
		return is_array( $records ) ? array_values( array_map( strval( ... ), array_column( $records, 'txt' ) ) ) : array();
	}
}
