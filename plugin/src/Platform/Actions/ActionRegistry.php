<?php
/**
 * All actions of the modules and add-ons.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Actions;

use Closure;
use Pressylo\Core\Container;
use Pressylo\Extension\Registry;
use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A request uses one of several hundred actions, so only that one is made.
 * An option remembers the name of each class. It is only a hint: when an action
 * is not found with it, or is not what it says, all are made and the option is
 * written again. So it never has to be cleared after an update.
 */
final class ActionRegistry {

	private const OPTION = 'pressylo_action_map';

	/**
	 * Actions that exist already.
	 *
	 * @var Registry<Action>
	 */
	private readonly Registry $made;

	/**
	 * Classes that are made when somebody asks for them.
	 *
	 * @var array<string, Container>
	 */
	private array $waiting = array();

	/**
	 * Why a class could not be made.
	 *
	 * @var array<string, string>
	 */
	private array $problems = array();

	/**
	 * Name by class, as they were the last time.
	 *
	 * @var array<string, string>|null
	 */
	private ?array $map = null;

	/**
	 * An empty list.
	 *
	 * @param Closure(): void|null $load Runs before something is looked up.
	 */
	public function __construct( private readonly ?Closure $load = null ) {
		$this->made = new Registry( Action::class );
	}

	/**
	 * Adds actions that are made when they are needed.
	 *
	 * @param Container            $container      Makes them.
	 * @param class-string<Action> ...$class_names Their classes.
	 */
	public function add_classes( Container $container, string ...$class_names ): void {
		foreach ( $class_names as $class_name ) {
			$this->waiting[ $class_name ] = $container;
		}
	}

	/**
	 * One action.
	 *
	 * @param string $name Its name.
	 */
	public function find( string $name ): ?Action {
		$this->load();
		$action = $this->made->find( $name );
		if ( ! $action && $this->waiting ) {
			$this->make( (string) array_search( $name, $this->read_map(), true ) );
			$action = $this->made->find( $name );
		}
		return $action ?? $this->get_all()[ $name ] ?? null;
	}

	/**
	 * All actions. This makes every one of them.
	 *
	 * @return array<string, Action>
	 */
	public function get_all(): array {
		$this->load();
		if ( $this->waiting ) {
			foreach ( array_keys( $this->waiting ) as $class_name ) {
				$this->make( $class_name );
			}
			$this->save_map();
		}
		return $this->made->get_all();
	}

	/**
	 * Why classes could not be made. All others work.
	 *
	 * @return array<string, string> Reasons by class.
	 */
	public function get_problems(): array {
		return $this->problems;
	}

	/**
	 * Lets the modules add their actions.
	 */
	private function load(): void {
		if ( $this->load ) {
			( $this->load )();
		}
	}

	/**
	 * Makes the action of a class. One that fails does not stop the others.
	 *
	 * @param string $class_name A class. Only one that a module has added is made.
	 */
	private function make( string $class_name ): void {
		$container = $this->waiting[ $class_name ] ?? null;
		if ( ! $container ) {
			return;
		}
		unset( $this->waiting[ $class_name ] );
		try {
			/**
			 * Checked in Registry::add().
			 *
			 * @var class-string<Action> $class_name
			 */
			$this->made->add( $container->get( $class_name ) );
		} catch ( Throwable $error ) {
			$this->problems[ $class_name ] = $error::class . ': ' . $error->getMessage();
		}
	}

	/**
	 * What was remembered.
	 *
	 * @return array<string, string>
	 */
	private function read_map(): array {
		if ( null === $this->map ) {
			$stored    = get_option( self::OPTION, array() );
			$this->map = is_array( $stored ) ? array_filter( $stored, 'is_string' ) : array();
		}
		return $this->map;
	}

	/**
	 * Remembers all actions, when something has changed.
	 */
	private function save_map(): void {
		$map = array();
		foreach ( $this->made->get_all() as $name => $action ) {
			$map[ $action::class ] = $name;
		}
		if ( $map !== $this->read_map() ) {
			$this->map = $map;
			update_option( self::OPTION, $map, false );
		}
	}
}
