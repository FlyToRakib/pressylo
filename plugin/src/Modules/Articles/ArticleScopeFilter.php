<?php
/**
 * Limits records that belong to an article.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Data\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For comments, corrections and other tables that only know the article.
 */
final class ArticleScopeFilter {

	/**
	 * Adds one condition: the article lies in the scope.
	 *
	 * @param AccessScope $scope   What the person may see.
	 * @param string      $table   Full name of the table "article_details".
	 * @param string[]    $choices Conditions so far. One of them is enough.
	 * @param list<mixed> $values  Values so far.
	 * @param string      $column  Column with the number of the article.
	 */
	public static function add( AccessScope $scope, string $table, array &$choices, array &$values, string $column = 'article_id' ): void {
		$columns = array(
			'own'     => 'author_id',
			'section' => 'main_section_id',
			'desk'    => 'desk_id',
		);
		foreach ( $columns as $type => $wanted ) {
			$ids = $scope->get_ids( $type );
			if ( $ids ) {
				$choices[] = '%i IN ( SELECT id FROM %i WHERE %i IN (' . Database::list_placeholders( count( $ids ) ) . ') )';
				array_push( $values, $column, $table, $wanted, ...$ids );
			}
		}
	}
}
