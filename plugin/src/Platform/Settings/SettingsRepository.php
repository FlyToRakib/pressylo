<?php
/**
 * Settings of all modules.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Settings;

use InvalidArgumentException;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\SettingsSection;
use Pressylo\Platform\Crypto\Encryptor;
use Pressylo\Platform\Data\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One option for each section, not loaded on every page. Secrets are stored
 * encrypted and never leave the server.
 */
final class SettingsRepository {

	/**
	 * What is needed.
	 *
	 * @param ExtensionRegistries $registries Sections with their schemas.
	 * @param Database            $database   Locks a section while it is changed.
	 * @param Encryptor           $encryptor  For secrets.
	 */
	public function __construct(
		private readonly ExtensionRegistries $registries,
		private readonly Database $database,
		private readonly Encryptor $encryptor,
	) {
	}

	/**
	 * All settings of a section, with the defaults of its schema. Secrets are
	 * left out: see get_secret().
	 *
	 * @param string $section Key of the section.
	 * @return array<string, mixed>
	 */
	public function get( string $section ): array {
		$stored = $this->read( $section );
		$values = array();
		foreach ( $this->get_fields( $section ) as $name => $schema ) {
			if ( self::is_secret( $schema ) ) {
				continue;
			}
			$values[ $name ] = $stored[ $name ] ?? $schema['default'] ?? null;
		}
		return $values;
	}

	/**
	 * A secret in readable form, only for the code that sends it to its service.
	 *
	 * @param string $section Key of the section.
	 * @param string $name    Name of the setting.
	 * @return string Empty when it is not set.
	 */
	public function get_secret( string $section, string $name ): string {
		$stored = $this->read( $section )[ $name ] ?? '';
		return is_string( $stored ) && '' !== $stored ? $this->encryptor->decrypt( $stored, "settings.{$section}.{$name}" ) : '';
	}

	/**
	 * Names of the secrets that are set, so the app can show dots.
	 *
	 * @param string $section Key of the section.
	 * @return list<string>
	 */
	public function get_secret_names( string $section ): array {
		$stored = $this->read( $section );
		$names  = array();
		foreach ( $this->get_fields( $section ) as $name => $schema ) {
			if ( self::is_secret( $schema ) && '' !== ( $stored[ $name ] ?? '' ) ) {
				$names[] = $name;
			}
		}
		return $names;
	}

	/**
	 * Two people may change different settings of one section at the same
	 * moment. The second one waits here until the transaction of the first one
	 * ends, and then sees its changes.
	 *
	 * @param string $section Key of the section.
	 */
	public function lock( string $section ): void {
		OptionCreator::create_if_missing( self::get_option_name( $section ), array() );
	}

	/**
	 * Changes some settings of a section, in the transaction of the action.
	 *
	 * @param string               $section Key of the section.
	 * @param array<string, mixed> $changes Checked values.
	 * @return array{0: array<string, mixed>, 1: array<string, mixed>} Old and new values for the audit log. Secrets are only dots.
	 */
	public function update( string $section, array $changes ): array {
		$option = self::get_option_name( $section );
		$this->lock( $section );
		$stored = $this->read( $section );
		$before = array();
		$after  = array();
		foreach ( $changes as $name => $value ) {
			$schema    = $this->get_fields( $section )[ $name ];
			$is_secret = self::is_secret( $schema );
			$old       = $stored[ $name ] ?? ( $is_secret ? '' : ( $schema['default'] ?? null ) );

			$before[ $name ] = $is_secret ? ( '' === $old ? null : '***' ) : $old;
			$after[ $name ]  = $is_secret ? ( '' === $value ? null : '*** ' . __( 'new', 'pressylo' ) ) : $value;
			$stored[ $name ] = $is_secret && '' !== $value ? $this->encryptor->encrypt( (string) $value, "settings.{$section}.{$name}" ) : $value;
		}
		$this->database->after_rollback(
			static function () use ( $option ): void {
				wp_cache_delete( $option, 'options' );
			}
		);
		update_option( $option, $stored, false );
		return array( $before, $after );
	}

	/**
	 * Encrypts all secrets with the present key when they still have an old one.
	 */
	public function renew_secrets(): void {
		foreach ( array_keys( $this->registries->settings_sections->get_all() ) as $section ) {
			$names = $this->get_secret_names( $section );
			if ( ! $names ) {
				continue;
			}
			$this->lock( $section );
			$stored = $this->read( $section );
			foreach ( $names as $name ) {
				$stored[ $name ] = $this->encryptor->renew( (string) $stored[ $name ], "settings.{$section}.{$name}" );
			}
			$this->database->after_rollback(
				static function () use ( $section ): void {
					wp_cache_delete( self::get_option_name( $section ), 'options' );
				}
			);
			update_option( self::get_option_name( $section ), $stored, false );
		}
	}

	/**
	 * Schemas of the settings by name.
	 *
	 * @param string $section Key of the section.
	 * @return array<string, array<string, mixed>>
	 * @throws InvalidArgumentException When there is no such section.
	 */
	private function get_fields( string $section ): array {
		$definition = $this->registries->settings_sections->find( $section );
		if ( ! $definition instanceof SettingsSection ) {
			throw new InvalidArgumentException( esc_html( "There is no settings section \"{$section}\"." ) );
		}
		return $definition->schema['properties'] ?? array();
	}

	/**
	 * What is stored.
	 *
	 * @param string $section Key of the section.
	 * @return array<string, mixed>
	 */
	private function read( string $section ): array {
		// One look at the database for all sections of a request.
		wp_prime_option_caches( array_map( self::get_option_name( ... ), array_keys( $this->registries->settings_sections->get_all() ) ) );
		$stored = get_option( self::get_option_name( $section ), array() );
		return is_array( $stored ) ? $stored : array();
	}

	/**
	 * Name of the option.
	 *
	 * @param string $section Key of the section.
	 */
	private static function get_option_name( string $section ): string {
		return "pressylo_{$section}_settings";
	}

	/**
	 * Whether a setting is a secret.
	 *
	 * @param array<string, mixed> $schema Schema of the setting.
	 */
	private static function is_secret( array $schema ): bool {
		return true === ( $schema['writeOnly'] ?? false );
	}
}
