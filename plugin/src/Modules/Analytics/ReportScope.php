<?php
/**
 * Limits reports to what a person may see.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Analytics;

use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Data\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The article decides, as everywhere. Its row is called "d" in all reports.
 */
final class ReportScope {

	private const COLUMNS = array(
		'own'     => 'd.author_id',
		'section' => 'd.main_section_id',
		'desk'    => 'd.desk_id',
	);

	/**
	 * Adds one condition.
	 *
	 * @param AccessScope  $scope      What the person may see.
	 * @param list<string> $conditions Conditions so far. All of them must be true.
	 * @param list<mixed>  $values     Values so far.
	 */
	public static function add( AccessScope $scope, array &$conditions, array &$values ): void {
		if ( $scope->is_everything ) {
			return;
		}
		$choices = array();
		foreach ( self::COLUMNS as $type => $column ) {
			$ids = $scope->get_ids( $type );
			if ( $ids ) {
				$choices[] = "{$column} IN ( " . Database::list_placeholders( count( $ids ) ) . ' )';
				array_push( $values, ...$ids );
			}
		}
		$conditions[] = $choices ? '( ' . implode( ' OR ', $choices ) . ' )' : '1 = 0';
	}
}
