<?php
/**
 * One list that modules and add-ons can extend.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Extension;

use Closure;
use InvalidArgumentException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Holds things of one kind, each under its own name.
 *
 * @template Item of Registrable
 */
final class Registry {

	/**
	 * Everything added so far.
	 *
	 * @var array<string, Item>
	 */
	private array $items = array();

	/**
	 * A list for one kind of thing.
	 *
	 * @param class-string<Item>   $item_type What may be added.
	 * @param Closure(): void|null $load      Runs before something is looked up.
	 */
	public function __construct( private readonly string $item_type, private readonly ?Closure $load = null ) {
	}

	/**
	 * Adds one or more.
	 *
	 * @param Registrable ...$items New ones.
	 * @throws InvalidArgumentException When the kind or the name is wrong, or the name is taken.
	 */
	public function add( Registrable ...$items ): void {
		foreach ( $items as $item ) {
			$key = $item->get_key();
			if ( ! $item instanceof $this->item_type ) {
				throw new InvalidArgumentException( esc_html( "\"{$key}\" is not a {$this->item_type}." ) );
			}
			if ( 1 !== preg_match( '/^[a-z][a-z0-9_]*(\.[a-z][a-z0-9_]*)?$/D', $key ) ) {
				throw new InvalidArgumentException( esc_html( "\"{$key}\" is not a valid name." ) );
			}
			if ( isset( $this->items[ $key ] ) ) {
				throw new InvalidArgumentException( esc_html( "\"{$key}\" is already used." ) );
			}
			$this->items[ $key ] = $item;
		}
	}

	/**
	 * One of them.
	 *
	 * @param string $key Its name.
	 * @return Item|null
	 */
	public function find( string $key ): ?Registrable {
		if ( $this->load ) {
			( $this->load )();
		}
		return $this->items[ $key ] ?? null;
	}

	/**
	 * All of them, in the order they were added.
	 *
	 * @return array<string, Item>
	 */
	public function get_all(): array {
		if ( $this->load ) {
			( $this->load )();
		}
		return $this->items;
	}
}
