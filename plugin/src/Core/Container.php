<?php
/**
 * Builds services when they are first needed.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Core;

use Closure;
use LogicException;
use ReflectionClass;
use ReflectionNamedType;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One object of each service class. What a constructor needs is found from the
 * types of its parameters, so no list of services has to be kept.
 */
final class Container {

	/**
	 * Services that exist already.
	 *
	 * @var array<class-string, object>
	 */
	private array $services = array();

	/**
	 * Classes that are being built now, to notice a circle.
	 *
	 * @var array<class-string, true>
	 */
	private array $in_progress = array();

	/**
	 * How to make services that need more than other services.
	 *
	 * @var array<class-string, Closure(): object>
	 */
	private array $factories = array();

	/**
	 * An empty container that can give itself.
	 */
	public function __construct() {
		$this->services[ self::class ] = $this;
	}

	/**
	 * Puts an existing object in, or replaces one.
	 *
	 * @param object $service The object.
	 */
	public function set( object $service ): void {
		$this->services[ $service::class ] = $service;
	}

	/**
	 * Tells how to make a service when it is needed for the first time.
	 *
	 * @param class-string      $class_name Its class.
	 * @param Closure(): object $factory    Makes it.
	 */
	public function set_factory( string $class_name, Closure $factory ): void {
		$this->factories[ $class_name ] = $factory;
	}

	/**
	 * The one object of a class.
	 *
	 * @template Service of object
	 * @param class-string<Service> $class_name Its class.
	 * @return Service
	 * @throws LogicException When it cannot be built.
	 */
	public function get( string $class_name ): object {
		if ( ! isset( $this->services[ $class_name ] ) ) {
			if ( isset( $this->in_progress[ $class_name ] ) ) {
				throw new LogicException( esc_html( "{$class_name} needs itself." ) );
			}
			$this->in_progress[ $class_name ] = true;
			try {
				$this->services[ $class_name ] = $this->build( $class_name );
			} finally {
				unset( $this->in_progress[ $class_name ] );
			}
		}
		/**
		 * The class is the key.
		 *
		 * @var Service $service
		 */
		$service = $this->services[ $class_name ];
		return $service;
	}

	/**
	 * Makes an object with everything its constructor needs.
	 *
	 * @param class-string $class_name Its class.
	 * @throws LogicException When a parameter is not a class.
	 */
	private function build( string $class_name ): object {
		if ( isset( $this->factories[ $class_name ] ) ) {
			return ( $this->factories[ $class_name ] )();
		}
		$constructor = ( new ReflectionClass( $class_name ) )->getConstructor();
		$needed      = array();
		foreach ( $constructor?->getParameters() ?? array() as $parameter ) {
			$type = $parameter->getType();
			if ( ! $type instanceof ReflectionNamedType || $type->isBuiltin() ) {
				throw new LogicException( esc_html( "{$class_name}: \"{$parameter->getName()}\" is not a service." ) );
			}
			/**
			 * Not a built-in type, so it is a class.
			 *
			 * @var class-string $needed_class
			 */
			$needed_class = $type->getName();
			$needed[]     = $this->get( $needed_class );
		}
		return new $class_name( ...$needed );
	}
}
