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
	 * The key that was in the database before the present one.
	 */
	private const OLD_OPTION = 'pressylo_encryption_key_old';

	/**
	 * Name of the key with which everything is encrypted now, and since when.
	 */
	private const RENEWED_OPTION = 'pressylo_encryption_key_renewed';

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
			// All with one query.
			wp_prime_option_caches( array( self::CHECK_OPTION, self::KEY_OPTION, self::OLD_OPTION ) );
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
		foreach ( array( $key, ...$this->read_old() ) as $known ) {
			if ( hash_equals( $check, self::create_check( $known ) ) ) {
				return '';
			}
		}
		return __( 'The encryption key was changed. Put the old key back into wp-config.php.', 'pressylo' );
	}

	/**
	 * What could be better.
	 *
	 * @return list<string>
	 */
	public function find_advice(): array {
		$advice = array();
		if ( ! $this->is_in_config_file() ) {
			$advice[] = __( 'The key lies in the database. It is safer as PRESSYLO_ENCRYPTION_KEY in wp-config.php.', 'pressylo' ) . ' ' . __( 'Write any new key there: 64 characters, only 0 to 9 and a to f. Nothing is lost.', 'pressylo' );
		}
		if ( '' !== $this->find_problem() ) {
			return $advice;
		}
		if ( $this->is_being_replaced() ) {
			$advice[] = __( 'Everything is being encrypted with a new key. Keep the old key until this message is gone. Data of modules that are switched off needs the old key until they are switched on.', 'pressylo' );
		} elseif ( defined( 'PRESSYLO_ENCRYPTION_KEY_OLD' ) ) {
			$advice[] = __( 'Nothing needs the old key any more. Remove the line PRESSYLO_ENCRYPTION_KEY_OLD from wp-config.php.', 'pressylo' );
		}
		return $advice;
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
	 * old one still opens old values.
	 *
	 * @param string $name    Name from an encrypted value.
	 * @param string $purpose What it is for.
	 * @return string|null Null when that key is gone.
	 */
	public function find_by_name( string $name, string $purpose ): ?string {
		foreach ( array( $this->get(), ...$this->read_old() ) as $key ) {
			if ( hash_equals( self::create_name( $key ), $name ) ) {
				return self::derive( $key, $purpose );
			}
		}
		return null;
	}

	/**
	 * Names of the keys that were replaced and can still open values.
	 *
	 * @return list<string>
	 */
	public function get_old_names(): array {
		return array_map( self::create_name( ... ), $this->read_old() );
	}

	/**
	 * Makes a new key in the database. The old one stays until nothing needs it.
	 * Only in a transaction.
	 */
	public function replace(): void {
		$old = bin2hex( $this->get() );
		$key = random_bytes( 32 );
		update_option( self::OLD_OPTION, $old, false );
		update_option( self::KEY_OPTION, bin2hex( $key ), false );
		update_option( self::CHECK_OPTION, self::create_check( $key ), false );
		delete_option( self::RENEWED_OPTION );
		$this->forget();
	}

	/**
	 * Lets only one person replace the key at a time. The others wait until the
	 * transaction ends and then see the newest key, so no key gets lost.
	 */
	public function lock(): void {
		$this->get();
		foreach ( array( self::OLD_OPTION, self::KEY_OPTION, self::CHECK_OPTION ) as $option ) {
			OptionCreator::create_if_missing( $option, '' );
		}
		$this->forget();
	}

	/**
	 * Reads the key again when a change of it was undone.
	 */
	public function read_again(): void {
		foreach ( array( self::OLD_OPTION, self::KEY_OPTION, self::CHECK_OPTION, self::RENEWED_OPTION, 'notoptions' ) as $option ) {
			wp_cache_delete( $option, 'options' );
		}
		$this->forget();
	}

	/**
	 * Whether values are still being encrypted with the present key.
	 */
	public function is_being_replaced(): bool {
		return array() !== $this->get_old_names() && 0 === $this->get_renewed_at();
	}

	/**
	 * When everything was encrypted with the present key. 0 for not yet.
	 */
	public function get_renewed_at(): int {
		$renewed = get_option( self::RENEWED_OPTION );
		return is_array( $renewed ) && $this->get_name() === ( $renewed['name'] ?? '' ) ? (int) $renewed['at'] : 0;
	}

	/**
	 * Remembers that nothing needs an old key any more.
	 */
	public function mark_as_renewed(): void {
		update_option(
			self::RENEWED_OPTION,
			array(
				'name' => $this->get_name(),
				'at'   => time(),
			),
			false
		);
	}

	/**
	 * Removes old keys from the database. One in wp-config.php is removed by a person.
	 */
	public function delete_old(): void {
		delete_option( self::OLD_OPTION );
		if ( $this->is_in_config_file() ) {
			delete_option( self::KEY_OPTION );
		}
	}

	/**
	 * Reads the key again the next time.
	 */
	private function forget(): void {
		unset( $this->keys[ get_current_blog_id() ] );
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
	 * Keys that are being replaced: from wp-config.php, and those that were in
	 * the database until now.
	 *
	 * @return list<string> 32 bytes each.
	 */
	private function read_old(): array {
		$keys = array( self::read_text( get_option( self::OLD_OPTION ) ) );
		if ( defined( 'PRESSYLO_ENCRYPTION_KEY_OLD' ) ) {
			$keys[] = self::read_text( constant( 'PRESSYLO_ENCRYPTION_KEY_OLD' ) );
		}
		if ( $this->is_in_config_file() ) {
			$keys[] = self::read_text( get_option( self::KEY_OPTION ) );
		}
		return array_values( array_diff( array_unique( array_filter( $keys ) ), array( (string) $this->read() ) ) );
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
