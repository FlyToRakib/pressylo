<?php
/**
 * Menus of the theme, for the Newsroom.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\FrontPage;

use Pressylo\Modules\Taxonomy\Terms;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Data\EditConflictException;
use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * They are normal menus of WordPress. The Newsroom sees them by their place in
 * the theme, because that is what an editor thinks of.
 */
final class SiteMenus {

	/**
	 * Entries of a menu at most.
	 */
	public const MOST_ITEMS = 100;

	/**
	 * Entries below entries below entries. No theme shows more.
	 */
	private const DEEPEST = 2;

	/**
	 * What an entry can lead to, by its name in WordPress.
	 */
	private const KINDS = array(
		'section' => array( 'taxonomy', Terms::SECTION ),
		'topic'   => array( 'taxonomy', Terms::TOPIC ),
		'page'    => array( 'post_type', 'page' ),
		'article' => array( 'post_type', 'post' ),
		'link'    => array( 'custom', 'custom' ),
	);

	/**
	 * All places of the theme with their menus.
	 *
	 * @return list<array<string, mixed>>
	 */
	public function describe_all(): array {
		$menus = array();
		foreach ( get_registered_nav_menus() as $place => $label ) {
			$menus[] = $this->describe( (string) $place, $label );
		}
		return $menus;
	}

	/**
	 * One place with its menu.
	 *
	 * @param string $place Place in the theme.
	 * @param string $label What the theme calls it.
	 * @return array<string, mixed>
	 */
	private function describe( string $place, string $label ): array {
		$menu  = $this->find_menu( $place );
		$items = $menu ? $this->read_items( $menu ) : array();
		return array(
			'place'   => $place,
			'label'   => $label,
			'name'    => $menu->name ?? '',
			'version' => crc32( (string) wp_json_encode( array( $menu->name ?? '', $items ) ) ),
			'items'   => $items,
		);
	}

	/**
	 * Finds a place of the theme.
	 *
	 * @param string $place   The place.
	 * @param int    $version Version that the person has seen.
	 * @return array<string, mixed>
	 * @throws ActionException When the theme does not have it.
	 * @throws EditConflictException When somebody was faster.
	 */
	public function find( string $place, int $version ): array {
		$label = get_registered_nav_menus()[ $place ] ?? throw ActionException::not_found();
		$menu  = $this->describe( $place, $label );
		if ( $menu['version'] !== $version ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Values of the record, encoded by REST.
			throw new EditConflictException( $menu );
		}
		return $menu;
	}

	/**
	 * The menu that stands at a place.
	 *
	 * @param string $place The place.
	 */
	private function find_menu( string $place ): ?WP_Term {
		$menu = wp_get_nav_menu_object( get_nav_menu_locations()[ $place ] ?? 0 );
		return $menu ? $menu : null;
	}

	/**
	 * Entries in the order in which readers see them.
	 *
	 * @param WP_Term $menu The menu.
	 * @return list<array{id: int, title: string, kind: string, object_id: int, url: string, level: int}>
	 */
	private function read_items( WP_Term $menu ): array {
		$below = array();
		foreach ( (array) wp_get_nav_menu_items( $menu, array( 'post_status' => 'publish' ) ) as $item ) {
			$below[ (int) $item->menu_item_parent ][] = $item;
		}
		$items = array();
		$add   = static function ( int $above, int $level ) use ( &$add, &$items, $below ): void {
			foreach ( $below[ $above ] ?? array() as $item ) {
				$kind    = array_search( array( $item->type, $item->object ), self::KINDS, true );
				$items[] = array(
					'id'        => (int) $item->ID,
					'title'     => wp_specialchars_decode( (string) $item->title, ENT_QUOTES ),
					'kind'      => $kind ? $kind : 'other',
					'object_id' => 'custom' === $item->type ? 0 : (int) $item->object_id,
					'url'       => (string) $item->url,
					'level'     => min( self::DEEPEST, $level ),
				);
				$add( (int) $item->ID, $level + 1 );
			}
		};
		$add( 0, 0 );
		return $items;
	}

	/**
	 * Replaces the menu at a place. Without entries the theme decides again.
	 *
	 * @param string                     $place The place.
	 * @param string                     $name  Name that readers see above a column.
	 * @param list<array<string, mixed>> $items Entries in their order.
	 * @return array<string, mixed> The place as it is now.
	 * @throws ActionException When something is wrong.
	 */
	public function save( string $place, string $name, array $items ): array {
		$label  = get_registered_nav_menus()[ $place ] ?? throw ActionException::not_found();
		$places = get_nav_menu_locations();
		if ( ! $items ) {
			unset( $places[ $place ] );
			set_theme_mod( 'nav_menu_locations', $places );
			return $this->describe( $place, $label );
		}
		$checked = array();
		foreach ( $items as $number => $item ) {
			$checked[] = ActionException::name_part( "items.{$number}", static fn(): array => self::check( $item ) );
		}
		$menu = $this->save_menu( $this->find_menu( $place ), '' === $name ? $label : $name );
		if ( ( $places[ $place ] ?? 0 ) !== $menu->term_id ) {
			set_theme_mod( 'nav_menu_locations', array( $place => $menu->term_id ) + $places );
		}
		$this->save_items( $menu, $checked );
		return $this->describe( $place, $label );
	}

	/**
	 * Makes the menu or changes its name.
	 *
	 * @param WP_Term|null $menu The menu. Null for a new one.
	 * @param string       $name Its name.
	 * @throws ActionException When WordPress refuses it.
	 */
	private function save_menu( ?WP_Term $menu, string $name ): WP_Term {
		if ( $menu && $menu->name === $name ) {
			return $menu;
		}
		$free   = $name;
		$number = 1;
		// Each menu of WordPress needs a name of its own.
		while ( $number < 20 && wp_get_nav_menu_object( $free ) ) {
			++$number;
			$free = "{$name} {$number}";
		}
		$id    = wp_update_nav_menu_object( $menu->term_id ?? 0, wp_slash( array( 'menu-name' => $free ) ) );
		$saved = is_wp_error( $id ) ? false : wp_get_nav_menu_object( $id );
		return $saved ? $saved : throw new ActionException( 'not_saved', esc_html__( 'WordPress could not save this menu.', 'pressylo' ), 409 );
	}

	/**
	 * Saves entries and takes those away that are missing.
	 *
	 * @param WP_Term                    $menu  The menu.
	 * @param list<array<string, mixed>> $items Checked entries.
	 * @throws ActionException When WordPress refuses one.
	 */
	private function save_items( WP_Term $menu, array $items ): void {
		$old   = array_column( (array) wp_get_nav_menu_items( $menu, array( 'post_status' => 'any' ) ), null, 'ID' );
		$above = array();
		$kept  = array();
		foreach ( $items as $place => $item ) {
			$known = isset( $kept[ $item['id'] ] ) ? null : $old[ $item['id'] ] ?? null;
			if ( 'other' === $item['kind'] && ! $known ) {
				continue;
			}
			$level = $place ? min( $item['level'], count( $above ) ) : 0;
			$above = array_slice( $above, 0, $level );
			$kind  = self::KINDS[ $item['kind'] ] ?? array( $known->type ?? 'custom', $known->object ?? 'custom' );
			$id    = wp_update_nav_menu_item(
				$menu->term_id,
				$known->ID ?? 0,
				wp_slash(
					array(
						'menu-item-title'       => $item['title'],
						'menu-item-type'        => $kind[0],
						'menu-item-object'      => $kind[1],
						'menu-item-object-id'   => 'other' === $item['kind'] ? $known->object_id ?? 0 : $item['object_id'],
						'menu-item-url'         => $item['url'],
						'menu-item-parent-id'   => $above ? end( $above ) : 0,
						'menu-item-position'    => $place + 1,
						'menu-item-status'      => 'publish',
						// What only wp-admin knows stays as it is.
						'menu-item-target'      => $known->target ?? '',
						'menu-item-attr-title'  => $known->attr_title ?? '',
						'menu-item-description' => $known->description ?? '',
						'menu-item-classes'     => implode( ' ', (array) ( $known->classes ?? array() ) ),
						'menu-item-xfn'         => $known->xfn ?? '',
					)
				)
			);
			if ( is_wp_error( $id ) ) {
				throw new ActionException( 'not_saved', esc_html( $id->get_error_message() ), 409 );
			}
			$above[]     = $id;
			$kept[ $id ] = true;
		}
		foreach ( array_diff_key( $old, $kept ) as $id => $unused ) {
			wp_delete_post( (int) $id, true );
		}
	}

	/**
	 * Checks an entry.
	 *
	 * @param array<string, mixed> $item What was sent.
	 * @return array{id: int, title: string, kind: string, object_id: int, url: string, level: int}
	 * @throws ActionException When it leads nowhere.
	 */
	private static function check( array $item ): array {
		$title = sanitize_text_field( $item['title'] ?? '' );
		$url   = 'link' === $item['kind'] ? self::clean_url( $item['url'] ?? '' ) : '';
		$id    = $item['object_id'] ?? 0;
		$known = match ( $item['kind'] ) {
			'link'             => '' !== $url,
			'section', 'topic' => term_exists( $id, self::KINDS[ $item['kind'] ][1] ),
			'page', 'article'  => get_post_type( $id ) === self::KINDS[ $item['kind'] ][1],
			default            => true,
		};
		if ( ! $known ) {
			throw ActionException::invalid_input( array( 'url' => esc_html__( 'Please say where this entry leads.', 'pressylo' ) ) );
		}
		if ( '' === $title && 'link' === $item['kind'] ) {
			throw ActionException::invalid_input( array( 'title' => esc_html__( 'Please give it a name.', 'pressylo' ) ) );
		}
		return array(
			'id'        => $item['id'] ?? 0,
			'title'     => $title,
			'kind'      => $item['kind'],
			'object_id' => $id,
			'url'       => $url,
			'level'     => $item['level'] ?? 0,
		);
	}

	/**
	 * An address of the web, of a page of this website, an email or a telephone.
	 *
	 * @param string $url What was written.
	 */
	private static function clean_url( string $url ): string {
		return esc_url_raw( trim( $url ), array( 'http', 'https', 'mailto', 'tel' ) );
	}

	/**
	 * Schema of an entry.
	 *
	 * @param bool $is_input Whether somebody sends it.
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_item_fields( bool $is_input = false ): array {
		return array(
			'id'        => InputFields::id( 0 ),
			'title'     => $is_input ? InputFields::text( 200 ) : array( 'type' => 'string' ),
			'kind'      => InputFields::choice( array( ...array_keys( self::KINDS ), 'other' ) ),
			'object_id' => InputFields::id( 0 ),
			'url'       => $is_input ? InputFields::text( 1000 ) : array( 'type' => 'string' ),
			'level'     => array(
				'type'    => 'integer',
				'minimum' => 0,
				'maximum' => self::DEEPEST,
			),
		);
	}

	/**
	 * Schema of a place.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		$text = array( 'type' => 'string' );
		return array(
			'place'   => $text,
			'label'   => $text,
			'name'    => $text,
			'version' => array( 'type' => 'integer' ),
			'items'   => InputFields::describe_list( self::get_item_fields() ),
		);
	}
}
