<?php
/**
 * Repairs many old articles for search engines.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Data\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only after a person has seen what it costs.
 */
final class ArchiveRepair {

	public const OPTION = 'pressylo_ai_archive_repair';

	private const OUTPUT_SIZE = 1500;

	/**
	 * What is needed.
	 *
	 * @param AiChangeRepository $changes  What can be repaired.
	 * @param AiCalls            $calls    Knows prices.
	 * @param Database           $database Length of the texts.
	 */
	public function __construct(
		private readonly AiChangeRepository $changes,
		private readonly AiCalls $calls,
		private readonly Database $database,
	) {
	}

	/**
	 * Schema of describe().
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		return array(
			'article_count' => array( 'type' => 'integer' ),
			'cost'          => array( 'type' => array( 'number', 'null' ) ),
			'is_running'    => InputFields::flag(),
			'left_count'    => array( 'type' => 'integer' ),
		);
	}

	/**
	 * How much there is to do, and what it costs about.
	 *
	 * @return array{article_count: int, cost: float|null, is_running: bool, left_count: int}
	 */
	public function describe(): array {
		global $wpdb;
		$count = $this->changes->count_repairable();
		$ids   = $count ? $this->changes->find_repairable( 50, false ) : array();
		$size  = $ids ? (int) $this->database->select_value( 'SELECT AVG( LENGTH( post_content ) ) FROM %i WHERE ID IN ( ' . Database::list_placeholders( count( $ids ), '%d' ) . ' )', array( $wpdb->posts, ...$ids ) ) : 0;
		// The rules and the older stories come on top of the text.
		$cost = $count ? $this->calls->estimate( AiTask::SeoRepair, $size + 6000, self::OUTPUT_SIZE ) : 0;
		$left = $this->get_left();
		return array(
			'article_count' => $count,
			'cost'          => null === $cost ? null : round( $cost * $count / 1_000_000, 2 ),
			'is_running'    => $left > 0,
			'left_count'    => $left,
		);
	}

	/**
	 * How many articles still wait for their turn.
	 */
	public function get_left(): int {
		// Another process may have stopped it.
		wp_cache_delete( self::OPTION, 'options' );
		return (int) get_option( self::OPTION, 0 );
	}

	/**
	 * Remembers how many are left.
	 *
	 * @param int $count How many. 0 stops it.
	 */
	public function set_left( int $count ): void {
		if ( $count > 0 ) {
			update_option( self::OPTION, $count, false );
		} else {
			delete_option( self::OPTION );
		}
	}
}
