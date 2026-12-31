<?php
/**
 * The steps of an article that AI writes.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Facts come first. Who writes the text sees only the facts.
 */
enum AiDraftStep: string {
	case Sources     = 'sources';
	case Facts       = 'facts';
	case Text        = 'text';
	case Check       = 'check';
	case Translation = 'translation';
	case Preparation = 'preparation';

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return match ( $this ) {
			self::Sources     => __( 'Read the sources', 'pressylo' ),
			self::Facts       => __( 'Collect the facts', 'pressylo' ),
			self::Text        => __( 'Write the text', 'pressylo' ),
			self::Check       => __( 'Check it against the facts', 'pressylo' ),
			self::Translation => __( 'Translate the text', 'pressylo' ),
			self::Preparation => __( 'Section, topics and search', 'pressylo' ),
		};
	}

	/**
	 * Steps of a kind of draft, in their order.
	 *
	 * @param string $kind "article", "translation" or "preparation".
	 * @return list<self>
	 */
	public static function get_all_for( string $kind ): array {
		return match ( $kind ) {
			'translation' => array( self::Translation, self::Preparation ),
			'preparation' => array( self::Preparation ),
			default       => array( self::Sources, self::Facts, self::Text, self::Check, self::Preparation ),
		};
	}

	/**
	 * What comes next.
	 *
	 * @param string $kind As above.
	 */
	public function get_next( string $kind ): ?self {
		$steps = self::get_all_for( $kind );
		return $steps[ (int) array_search( $this, $steps, true ) + 1 ] ?? null;
	}
}
