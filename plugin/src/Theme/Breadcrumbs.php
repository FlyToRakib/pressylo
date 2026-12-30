<?php
/**
 * The way to the present page.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Theme;

use Pressylo\Modules\Articles\PublicArticles;
use Pressylo\Modules\Taxonomy\Terms;
use WP_Post;
use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The same parts as in the address: country, then Dhaka.
 */
final class Breadcrumbs {

	/**
	 * What is needed.
	 *
	 * @param PublicPages    $pages    Our own pages.
	 * @param PublicArticles $articles Tells the main section.
	 */
	public function __construct(
		private readonly PublicPages $pages,
		private readonly PublicArticles $articles,
	) {
	}

	/**
	 * From the front page to the page above the present one, and the present one
	 * at the end when it is a list.
	 *
	 * @return list<array{label: string, url: string}>
	 */
	public function get(): array {
		if ( is_front_page() ) {
			return array();
		}
		$object = get_queried_object();
		$steps  = array(
			array(
				'label' => __( 'Home', 'pressylo' ),
				'url'   => home_url( '/' ),
			),
		);
		$view   = $this->pages->get_current_view();
		return match ( true ) {
			null !== $view => array( ...$steps, self::describe( $view->title, '' ) ),
			$object instanceof WP_Post && 'post' === $object->post_type => array( ...$steps, ...self::list_sections( $this->articles->describe( $object->ID )['section']['id'] ?? 0 ) ),
			$object instanceof WP_Post => array( ...$steps, ...self::list_pages( $object ) ),
			$object instanceof WP_Term && Terms::SECTION === $object->taxonomy => array( ...$steps, ...self::list_sections( $object->term_id ) ),
			$object instanceof WP_Term => array( ...$steps, self::describe( Terms::get_name( $object ), is_string( get_term_link( $object ) ) ? get_term_link( $object ) : '' ) ),
			default => $steps,
		};
	}

	/**
	 * A section after those above it.
	 *
	 * @param int $id The section.
	 * @return list<array{label: string, url: string}>
	 */
	private static function list_sections( int $id ): array {
		$steps = array();
		foreach ( $id ? array( ...array_reverse( get_ancestors( $id, Terms::SECTION, 'taxonomy' ) ), $id ) : array() as $section_id ) {
			$section = PublicArticles::describe_section( $section_id );
			$steps[] = self::describe( $section['name'], $section['url'] );
		}
		return $steps;
	}

	/**
	 * Pages above a page.
	 *
	 * @param WP_Post $page The page.
	 * @return list<array{label: string, url: string}>
	 */
	private static function list_pages( WP_Post $page ): array {
		return array_values( array_map( static fn( int $id ): array => self::describe( get_the_title( $id ), (string) get_permalink( $id ) ), array_reverse( get_post_ancestors( $page ) ) ) );
	}

	/**
	 * One step.
	 *
	 * @param string $label Its name.
	 * @param string $url   Its address.
	 * @return array{label: string, url: string}
	 */
	private static function describe( string $label, string $url ): array {
		return array(
			'label' => $label,
			'url'   => $url,
		);
	}
}
