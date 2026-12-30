<?php
/**
 * Where and when a campaign is shown.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * About pages and clocks, never about readers.
 */
final class Targeting {

	/**
	 * Kinds of pages.
	 */
	public const PAGES = array( 'front', 'section', 'topic', 'author', 'article', 'live_blog', 'coverage', 'list' );

	/**
	 * Schema.
	 *
	 * @return array<string, mixed>
	 */
	public static function describe(): array {
		$numbers = static fn( int $most ): array => array(
			'type'        => 'array',
			'items'       => array(
				'type'    => 'integer',
				'minimum' => 0,
				'maximum' => $most,
			),
			'uniqueItems' => true,
			'maxItems'    => $most + 1,
			'default'     => array(),
		);
		return array(
			'default' => array(),
		) + InputFields::describe(
			array(
				'section_ids'          => InputFields::ids( 50 ),
				'excluded_section_ids' => InputFields::ids( 50 ),
				'topic_ids'            => InputFields::ids( 50 ),
				'excluded_topic_ids'   => InputFields::ids( 50 ),
				'pages'                => self::describe_words( self::PAGES ),
				'devices'              => self::describe_words( AdSlots::DEVICES ),
				'days'                 => $numbers( 6 ),
				'hours'                => $numbers( 23 ),
				'languages'            => array(
					'type'     => 'array',
					'items'    => array( 'pattern' => '^[a-z]{2,3}$' ) + InputFields::text( 3, 2 ),
					'maxItems' => 20,
					'default'  => array(),
				),
			),
			array()
		);
	}

	/**
	 * Some of these words.
	 *
	 * @param list<string> $choices The words.
	 * @return array<string, mixed>
	 */
	private static function describe_words( array $choices ): array {
		return array(
			'type'        => 'array',
			'items'       => InputFields::choice( $choices ),
			'uniqueItems' => true,
			'default'     => array(),
		);
	}

	/**
	 * Leaves out what is empty. Nothing means everywhere and always.
	 *
	 * @param array<string, mixed> $input What a person chose.
	 * @return array<string, list<int|string>>
	 */
	public static function clean( array $input ): array {
		$chosen = array_filter( array_intersect_key( $input, self::describe()['properties'] ), static fn( mixed $values ): bool => is_array( $values ) && array() !== $values );
		return array_map( static fn( array $values ): array => array_values( array_unique( $values ) ), $chosen );
	}

	/**
	 * Whether a campaign belongs on a page. Device, days and hours are checked in
	 * the browser, because a page is kept for a while.
	 *
	 * @param array<string, list<int|string>> $targeting From clean().
	 * @param AdPage                          $page      The page.
	 */
	public static function matches( array $targeting, AdPage $page ): bool {
		$sections = $targeting['section_ids'] ?? array();
		$topics   = $targeting['topic_ids'] ?? array();
		return ( ! isset( $targeting['pages'] ) || in_array( $page->kind, $targeting['pages'], true ) )
			&& ( ! isset( $targeting['languages'] ) || in_array( $page->language, $targeting['languages'], true ) )
			&& ( ( ! $sections && ! $topics ) || array_intersect( $sections, $page->section_ids ) || array_intersect( $topics, $page->topic_ids ) )
			&& ! array_intersect( $targeting['excluded_section_ids'] ?? array(), $page->section_ids )
			&& ! array_intersect( $targeting['excluded_topic_ids'] ?? array(), $page->topic_ids );
	}
}
