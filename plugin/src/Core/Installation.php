<?php
/**
 * The few facts that every page needs.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The only option of Pressylo that WordPress loads on each page.
 */
final class Installation {

	private const OPTION = 'pressylo_core';

	/**
	 * What is stored.
	 *
	 * @return array{database_version?: string, site_address?: string, modules?: array<string, bool>, newsroom_bases?: list<string>, account_bases?: list<string>, delete_data?: bool}
	 */
	private function read(): array {
		$stored = get_option( self::OPTION, array() );
		return is_array( $stored ) ? $stored : array();
	}

	/**
	 * Changes a part of it.
	 *
	 * @param array{database_version?: string, site_address?: string, modules?: array<string, bool>, newsroom_bases?: list<string>, account_bases?: list<string>, delete_data?: bool} $changes New values.
	 */
	private function write( array $changes ): void {
		update_option( self::OPTION, $changes + $this->read(), true );
	}

	/**
	 * Which database steps are done. Empty before the first one.
	 */
	public function get_database_version(): string {
		return $this->read()['database_version'] ?? '';
	}

	/**
	 * Remembers that the database is ready, and at which address.
	 *
	 * @param string $version Short sum of all steps.
	 */
	public function save_database_version( string $version ): void {
		$this->write(
			array(
				'database_version' => $version,
				'site_address'     => $this->read()['site_address'] ?? $this->get_current_address(),
			)
		);
	}

	/**
	 * Whether this is still the site it was installed on. A copy on another
	 * address must not contact anybody.
	 */
	public function is_original_site(): bool {
		$address = $this->read()['site_address'] ?? '';
		return '' === $address || $address === $this->get_current_address();
	}

	/**
	 * Somebody has said that this is the real site at a new address.
	 */
	public function confirm_address(): void {
		$this->write( array( 'site_address' => $this->get_current_address() ) );
	}

	/**
	 * Addresses of the Newsroom, the present one first and then earlier ones.
	 *
	 * @return list<string> Empty before one was chosen.
	 */
	public function get_newsroom_bases(): array {
		return $this->read()['newsroom_bases'] ?? array();
	}

	/**
	 * Remembers addresses of the Newsroom.
	 *
	 * @param list<string> $bases The present one first.
	 */
	public function save_newsroom_bases( array $bases ): void {
		$this->write( array( 'newsroom_bases' => $bases ) );
	}

	/**
	 * Addresses of the area for readers, the present one first and then earlier ones.
	 *
	 * @return non-empty-list<string>
	 */
	public function get_account_bases(): array {
		$bases = $this->read()['account_bases'] ?? array();
		return $bases ? $bases : array( 'account' );
	}

	/**
	 * Moves the area for readers. Links to the old address keep working.
	 *
	 * @param string $base A free address.
	 */
	public function change_account_base( string $base ): void {
		$this->write( array( 'account_bases' => array_slice( array_values( array_unique( array( $base, ...$this->get_account_bases() ) ) ), 0, 5 ) ) );
	}

	/**
	 * Whether the newspaper switched a module on or off.
	 *
	 * @param string $module Key of the module.
	 * @return bool|null Null when nobody decided.
	 */
	public function get_module_choice( string $module ): ?bool {
		return $this->read()['modules'][ $module ] ?? null;
	}

	/**
	 * Switches a module on or off. Its data stays.
	 *
	 * @param string $module     Key of the module.
	 * @param bool   $is_enabled On or off.
	 */
	public function save_module_choice( string $module, bool $is_enabled ): void {
		$this->write( array( 'modules' => array( $module => $is_enabled ) + ( $this->read()['modules'] ?? array() ) ) );
	}

	/**
	 * Whether everything goes when somebody deletes the plugin.
	 */
	public function is_data_deleted_at_the_end(): bool {
		return true === ( $this->read()['delete_data'] ?? false );
	}

	/**
	 * Remembers that choice.
	 *
	 * @param bool $is_deleted Whether everything goes then.
	 */
	public function save_deletion_choice( bool $is_deleted ): void {
		$this->write( array( 'delete_data' => $is_deleted ) );
	}

	/**
	 * Address without "https" and "www", so switching those on is no move.
	 */
	private function get_current_address(): string {
		return (string) preg_replace( '~^https?://(www\.)?~i', '', untrailingslashit( home_url() ) );
	}
}
