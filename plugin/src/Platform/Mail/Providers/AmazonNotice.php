<?php
/**
 * Checks messages of Amazon.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Mail\Providers;

use Closure;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Everybody can write to our address, so the signature decides.
 */
final class AmazonNotice {

	private const SIGNED = array(
		'Notification'             => array( 'Message', 'MessageId', 'Subject', 'Timestamp', 'TopicArn', 'Type' ),
		'SubscriptionConfirmation' => array( 'Message', 'MessageId', 'SubscribeURL', 'Timestamp', 'Token', 'TopicArn', 'Type' ),
	);

	/**
	 * Whether an address belongs to Amazon SNS.
	 *
	 * @param string $url The address.
	 */
	public static function is_amazon( string $url ): bool {
		return 'https' === wp_parse_url( $url, PHP_URL_SCHEME ) && 1 === preg_match( '/^sns\.[a-z0-9-]{3,}\.amazonaws\.com(\.cn)?$/iD', (string) wp_parse_url( $url, PHP_URL_HOST ) );
	}

	/**
	 * Whether Amazon has written a message, not long ago.
	 *
	 * @param array<string, mixed>    $notice   The message.
	 * @param Closure(string): string $download Fetches a certificate.
	 */
	public static function is_signed( array $notice, Closure $download ): bool {
		$names = self::SIGNED[ $notice['Type'] ?? '' ] ?? null;
		$url   = (string) ( $notice['SigningCertURL'] ?? '' );
		if ( ! $names || ! self::is_amazon( $url ) || ! str_ends_with( (string) wp_parse_url( $url, PHP_URL_PATH ), '.pem' ) || abs( time() - (int) strtotime( (string) ( $notice['Timestamp'] ?? '' ) ) ) > DAY_IN_SECONDS ) {
			return false;
		}
		$text = '';
		foreach ( $names as $name ) {
			$text .= isset( $notice[ $name ] ) ? "{$name}\n{$notice[ $name ]}\n" : '';
		}
		$cache = 'pressylo_amazon_' . md5( $url );
		$saved = get_transient( $cache );
		$file  = is_string( $saved ) ? $saved : $download( $url );
		$key   = str_contains( $file, 'BEGIN CERTIFICATE' ) ? openssl_pkey_get_public( $file ) : false;
		if ( ! $key ) {
			return false;
		}
		set_transient( $cache, $file, DAY_IN_SECONDS );
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- This is how the signature is sent.
		$signature = (string) base64_decode( (string) ( $notice['Signature'] ?? '' ), true );
		$algorithm = '2' === ( $notice['SignatureVersion'] ?? '' ) ? OPENSSL_ALGO_SHA256 : OPENSSL_ALGO_SHA1;
		return 1 === openssl_verify( $text, $signature, $key, $algorithm );
	}
}
