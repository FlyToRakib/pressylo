<?php
/**
 * All modules, and which of them run.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Extension;

use Pressylo\Core\Container;
use Pressylo\Core\Installation;
use Pressylo\Core\Module;
use Pressylo\Platform\Data\Migration;
use InvalidArgumentException;
use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A module that cannot run is left out with a notice. All others keep working.
 */
final class ModuleRegistry {

	/**
	 * Everything that was added.
	 *
	 * @var array<string, Module>
	 */
	private array $modules = array();

	/**
	 * Why a module does not run, by its key.
	 *
	 * @var array<string, string>
	 */
	private array $problems = array();

	/**
	 * Reads the choices of the newspaper.
	 *
	 * @param Installation $installation Stored choices.
	 */
	public function __construct( private readonly Installation $installation ) {
	}

	/**
	 * Adds a module. Add-ons call this in the hook pressylo_register_modules.
	 *
	 * @param Module $module The module.
	 * @throws InvalidArgumentException When its name is wrong or taken.
	 */
	public function add( Module $module ): void {
		$key = $module->get_key();
		if ( 1 !== preg_match( '/^[a-z][a-z0-9_]*$/D', $key ) || isset( $this->modules[ $key ] ) ) {
			throw new InvalidArgumentException( esc_html( "\"{$key}\" is not a free module name." ) );
		}
		$this->modules[ $key ] = $module;
	}

	/**
	 * Every module that is on and can run, each after those it needs.
	 *
	 * @return array<string, Module>
	 */
	public function get_enabled(): array {
		$enabled = array();
		foreach ( array_keys( $this->modules ) as $key ) {
			$this->collect( $key, $enabled, array() );
		}
		return $enabled;
	}

	/**
	 * All modules, also those that are off.
	 *
	 * @return array<string, Module>
	 */
	public function get_all(): array {
		return $this->modules;
	}

	/**
	 * Switches an optional module on or off. Its data stays.
	 *
	 * @param string $key        Key of the module.
	 * @param bool   $is_enabled On or off.
	 * @throws InvalidArgumentException When there is no such optional module.
	 */
	public function set_enabled( string $key, bool $is_enabled ): void {
		if ( ! isset( $this->modules[ $key ] ) || $this->modules[ $key ]->is_core() ) {
			throw new InvalidArgumentException( esc_html( "\"{$key}\" cannot be switched on or off." ) );
		}
		$this->installation->save_module_choice( $key, $is_enabled );
	}

	/**
	 * Lets every enabled module add its hooks.
	 *
	 * @param Container $container Services.
	 */
	public function start_all( Container $container ): void {
		foreach ( $this->get_enabled() as $key => $module ) {
			try {
				$module->start( $container );
			} catch ( Throwable $error ) {
				$this->report_problem( $key, $error::class . ': ' . $error->getMessage() );
			}
		}
	}

	/**
	 * Lets every enabled module fill the registries. What a broken module added
	 * before it failed stays, and does no harm.
	 *
	 * @param ExtensionRegistries $registries All lists.
	 * @param Container           $container  Services.
	 */
	public function register_all( ExtensionRegistries $registries, Container $container ): void {
		foreach ( $this->get_enabled() as $key => $module ) {
			if ( isset( $this->problems[ $key ] ) ) {
				continue;
			}
			try {
				$module->register( $registries, $container );
			} catch ( Throwable $error ) {
				$this->report_problem( $key, $error::class . ': ' . $error->getMessage() );
			}
		}
	}

	/**
	 * All database steps of the enabled modules.
	 *
	 * @return Migration[]
	 */
	public function get_migrations(): array {
		$migrations = array();
		foreach ( $this->get_enabled() as $module ) {
			array_push( $migrations, ...array_values( $module->get_migrations() ) );
		}
		return $migrations;
	}

	/**
	 * Remembers why a module does not run.
	 *
	 * @param string $key    Key of the module.
	 * @param string $reason What went wrong.
	 */
	public function report_problem( string $key, string $reason ): void {
		if ( ! isset( $this->problems[ $key ] ) ) {
			$this->problems[ $key ] = $reason;
		}
	}

	/**
	 * Why modules do not run.
	 *
	 * @return array<string, string>
	 */
	public function get_problems(): array {
		return $this->problems;
	}

	/**
	 * Adds a module after those it needs.
	 *
	 * @param string                $key     Key of the module.
	 * @param array<string, Module> $enabled The result so far.
	 * @param string[]              $waiting Modules that wait for this one.
	 * @return bool Whether it runs.
	 */
	private function collect( string $key, array &$enabled, array $waiting ): bool {
		if ( isset( $enabled[ $key ] ) ) {
			return true;
		}
		$module = $this->modules[ $key ] ?? null;
		if ( ! $module || in_array( $key, $waiting, true ) ) {
			return false;
		}
		if ( ! $module->is_core() && ! ( $this->installation->get_module_choice( $key ) ?? $module->is_enabled_at_first() ) ) {
			return false;
		}
		if ( PRESSYLO_EXTENSION_API !== $module->get_extension_api() ) {
			$this->report_problem( $key, 'extension_api' );
			return false;
		}
		foreach ( $module->get_required_modules() as $required ) {
			if ( ! $this->collect( $required, $enabled, array( ...$waiting, $key ) ) ) {
				$this->report_problem( $key, "needs:{$required}" );
				return false;
			}
		}
		if ( str_starts_with( $this->problems[ $key ] ?? '', 'needs:' ) ) {
			// What it needs has been switched on in the meantime.
			unset( $this->problems[ $key ] );
		}
		$enabled[ $key ] = $module;
		return true;
	}
}
