<?php
/**
 * The key that protects secrets.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Crypto;

use SensitiveParameter;

use Pressylo\Platform\Settings\OptionCreator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Best is a key in wp-config.php, because then a copy of the database alone
 * reveals nothing. Without it, Pressylo makes a key and keeps it in the database.
 *
 * Once something was encrypted, a missing or different key is never replaced:
 * a new key would make all old data unreadable without anybody noticing.
 */
final class EncryptionKey {

	private const KEY_OPTION   = 'pressylo_encryption_key';
	private const CHECK_OPTION = 'pressylo_encryption_key_check';

	/**
	 * Checked keys by site. In a network each site is its own newspaper.
	 *
	 * @var array<int, string>
	 */
	private array $keys = array();

	/**
	 * A key for one purpose. Keys of different purposes say nothing about
	 * each other.
	 *
	 * @param string $purpose For example "files".
	 * @return string 32 bytes.
	 */
	public function get_for( string $purpose ): string {
		return self::derive( $this->get(), $purpose );
	}

	/**
	 * A key for one purpose, made from any key.
	 *
	 * @param string $key     32 bytes.
	 * @param string $purpose For example "backups".
	 * @return string 32 bytes.
	 */
	public static function derive( #[SensitiveParameter] string $key, string $purpose ): string {
		return hash_hkdf( 'sha256', $key, 32, "pressylo/{$purpose}" );
	}

	/**
	 * The key itself.
	 *
	 * @return string 32 bytes.
	 * @throws EncryptionException When it is missing, wrong or changed.
	 */
	public function get(): string {
		$site_id = get_current_blog_id();
		if ( ! isset( $this->keys[ $site_id ] ) ) {
			// Both with one query.
			wp_prime_option_caches( array( self::CHECK_OPTION, self::KEY_OPTION ) );
			$problem = $this->find_problem();
			if ( '' !== $problem ) {
				throw new EncryptionException( esc_html( $problem ) );
			}
			$key = $this->read() ?? $this->create();
			if ( ! hash_equals( (string) get_option( self::CHECK_OPTION ), self::create_check( $key ) ) ) {
				// The first use of a key that replaces the old one, or of a new site.
				update_option( self::CHECK_OPTION, self::create_check( $key ), false );
			}
			$this->keys[ $site_id ] = $key;
		}
		return $this->keys[ $site_id ];
	}

	/**
	 * What is wrong with the key.
	 *
	 * @return string Empty when it can be used or made.
	 */
	public function find_problem(): string {
		if ( defined( 'PRESSYLO_ENCRYPTION_KEY' ) && null === $this->read() ) {
			return __( 'PRESSYLO_ENCRYPTION_KEY in wp-config.php must have 64 characters, only 0 to 9 and a to f.', 'pressylo' );
		}
		$check = get_option( self::CHECK_OPTION );
		$key   = $this->read();
		if ( ! is_string( $check ) ) {
			return '';
		}
		if ( null === $key ) {
			return __( 'The encryption key is missing. Put the old key back into wp-config.php.', 'pressylo' );
		}
		$old_key = $this->read_old();
		return hash_equals( $check, self::create_check( $key ) ) || ( null !== $old_key && hash_equals( $check, self::create_check( $old_key ) ) ) ? '' : __( 'The encryption key was changed. Put the old key back into wp-config.php.', 'pressylo' );
	}

	/**
	 * Whether the key is outside the database.
	 */
	public function is_in_config_file(): bool {
		return defined( 'PRESSYLO_ENCRYPTION_KEY' );
	}

	/**
	 * Short name of the current key. It stands before every encrypted value.
	 */
	public function get_name(): string {
		return self::create_name( $this->get() );
	}

	/**
	 * The key with a name, for one purpose. While a key is being replaced, the
	 * old one is in PRESSYLO_ENCRYPTION_KEY_OLD and still opens old values.
	 *
	 * @param string $name    Name from an encrypted value.
	 * @param string $purpose What it is for.
	 * @return string|null Null when that key is gone.
	 */
	public function find_by_name( string $name, string $purpose ): ?string {
		foreach ( array( $this->get(), $this->read_old() ) as $key ) {
			if ( null !== $key && hash_equals( self::create_name( $key ), $name ) ) {
				return self::derive( $key, $purpose );
			}
		}
		return null;
	}

	/**
	 * Name of a key. It does not reveal the key.
	 *
	 * @param string $key A key.
	 */
	private static function create_name( #[SensitiveParameter] string $key ): string {
		return substr( self::create_check( $key ), 0, 8 );
	}

	/**
	 * Bytes of a key that is written with 64 characters.
	 *
	 * @param mixed $text The text.
	 */
	private static function read_text( #[SensitiveParameter] mixed $text ): ?string {
		return is_string( $text ) && 1 === preg_match( '/^[0-9a-f]{64}$/Di', $text ) ? (string) hex2bin( $text ) : null;
	}

	/**
	 * Reads the key from wp-config.php or the database.
	 *
	 * @return string|null 32 bytes.
	 */
	private function read(): ?string {
		$text = defined( 'PRESSYLO_ENCRYPTION_KEY' ) ? constant( 'PRESSYLO_ENCRYPTION_KEY' ) : get_option( self::KEY_OPTION );
		return self::read_text( $text );
	}

	/**
	 * The key that is being replaced: from wp-config.php, or the one that was in
	 * the database until now.
	 *
	 * @return string|null 32 bytes.
	 */
	private function read_old(): ?string {
		if ( defined( 'PRESSYLO_ENCRYPTION_KEY_OLD' ) ) {
			return self::read_text( constant( 'PRESSYLO_ENCRYPTION_KEY_OLD' ) );
		}
		return $this->is_in_config_file() ? self::read_text( get_option( self::KEY_OPTION ) ) : null;
	}

	/**
	 * Remembers the key of a new site, and makes one when there is none.
	 *
	 * @throws EncryptionException When it could not be saved.
	 */
	private function create(): string {
		if ( ! $this->is_in_config_file() ) {
			// Another request may have been first. Then its key counts.
			OptionCreator::create_if_missing( self::KEY_OPTION, bin2hex( random_bytes( 32 ) ) );
		}
		$key = $this->read() ?? throw new EncryptionException( esc_html__( 'The encryption key could not be saved.', 'pressylo' ) );
		OptionCreator::create_if_missing( self::CHECK_OPTION, self::create_check( $key ) );
		return $key;
	}

	/**
	 * Proof of a key that does not reveal it.
	 *
	 * @param string $key 32 bytes.
	 */
	private static function create_check( string $key ): string {
		return hash_hmac( 'sha256', 'pressylo key check', $key );
	}
}
