<?php
/**
 * Fills a test site with very many articles over ten years, in the real tables.
 * One article is made by the product, and the database copies it.
 *
 * wp eval-file fill-articles.php 1000000
 *
 * @package Pressylo
 */

use Pressylo\Core\Plugin;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Actions\ActionRunner;

// phpcs:disable WordPress.DB -- Fast work on a test site, with numbers and names from here only.
global $wpdb;
$count = (int) $args[0];
wp_set_current_user( 1 );

$sections = array();
foreach ( range( 1, 60 ) as $number ) {
	$sections[] = (int) wp_insert_term( "Section {$number}", 'category' )['term_id'];
}
$topics = array();
foreach ( range( 1, 200 ) as $number ) {
	$topics[] = (int) wp_insert_term( "Topic {$number}", 'post_tag' )['term_id'];
}
$article = Plugin::get_container()->get( ActionRunner::class )->run(
	'articles.create_article',
	array(
		'headline'        => 'First article',
		'content'         => str_repeat( "<!-- wp:paragraph -->\n<p>নদীপারের গ্রামে আজ নতুন সেতু চালু হয়েছে। The bridge opened today and people crossed it on foot.</p>\n<!-- /wp:paragraph -->\n\n", 12 ),
		'main_section_id' => $sections[0],
	),
	Actor::for_user( 1, Surface::Newsroom )
);
$first   = (int) $article['id'];

/**
 * Columns of a row with other values for some of them.
 *
 * @param string                $table   The table.
 * @param array<string, string> $changes SQL by column.
 */
$copy = static function ( string $table, array $changes ) use ( $wpdb ): array {
	$columns = $wpdb->get_col( "SHOW COLUMNS FROM {$table}" );
	return array( implode( ', ', $columns ), implode( ', ', array_map( static fn( string $column ): string => $changes[ $column ] ?? "t.{$column}", $columns ) ) );
};
$prefix  = $wpdb->prefix . 'pressylo_';
$wpdb->query( "SET SESSION sql_mode = '', unique_checks = 0, foreign_key_checks = 0" );
$wpdb->query( 'CREATE TABLE test_digits (d INT PRIMARY KEY)' );
$wpdb->query( 'INSERT INTO test_digits VALUES (0),(1),(2),(3),(4),(5),(6),(7),(8),(9)' );
$wpdb->query( "INSERT INTO {$prefix}author_profiles (user_id, display_name, slug, job_title, biography, expertise, photo_id, links, is_public, created_at, created_by, updated_at, lock_version) SELECT NULL, CONCAT('Author ', n), CONCAT('author-', n), '', '', '', 0, '{}', 1, NOW(), 1, NOW(), 1 FROM (SELECT 1 + a.d + 10 * b.d + 100 * c.d AS n FROM test_digits a, test_digits b, test_digits c WHERE c.d < 4) numbers" );
$author  = (int) $wpdb->get_var( "SELECT MIN(id) FROM {$prefix}author_profiles WHERE slug = 'author-1'" );
$start   = $first + 1000;
$moment  = "UTC_TIMESTAMP() - INTERVAL ({$count} - n) * 315 SECOND";
// Almost everything is published. The newest 60,000 have all other states too.
$status  = "CASE WHEN n % 1000 < 970 OR n < {$count} - 60000 THEN 'publish' WHEN n % 1000 < 990 THEN 'draft' ELSE 'pending' END";
$words   = "CONCAT(ELT(1 + n % 8, 'সেতু', 'রেললাইন', 'বিদ্যালয়', 'River', 'Market', 'Harvest', 'Budget', 'নির্বাচন'), ' ', ELT(1 + n DIV 8 % 7, 'আবার চালু', 'report shows', 'নতুন নিয়ম', 'after the flood', 'opens today', 'নিয়ে আলোচনা', 'in the north'), ' ', n)";
// Few sections have most of the articles.
$section = "{$sections[0]} + FLOOR(POW(RAND(n), 3) * 60)";
$topic   = "{$topics[0]} + FLOOR(POW(RAND(n + 1), 3) * 200)";
$post    = $copy(
	$wpdb->posts,
	array(
		'ID'                => "{$start} + n",
		'post_date'         => $moment,
		'post_date_gmt'     => $moment,
		'post_modified'     => $moment,
		'post_modified_gmt' => $moment,
		'post_title'        => $words,
		'post_name'         => "CONCAT('article-', n)",
		'post_status'       => $status,
		'guid'              => "CONCAT('article-', n)",
	)
);
$details = $copy(
	"{$prefix}article_details",
	array(
		'id'              => "{$start} + n",
		'post_status'     => $status,
		'stage'           => "CASE {$status} WHEN 'publish' THEN 'published' WHEN 'draft' THEN ELT(1 + n % 2, 'writing', 'returned') ELSE ELT(1 + n % 5, 'section_edit', 'copy_edit', 'fact_check', 'legal_review', 'ready') END",
		'published_at'    => "CASE {$status} WHEN 'publish' THEN {$moment} ELSE NULL END",
		'main_section_id' => $section,
		'created_at'      => $moment,
		'updated_at'      => $moment,
	)
);
$step    = 50000;
for ( $from = 0; $from < $count; $from += $step ) {
	$numbers = "(SELECT {$from} + a.d + 10*b.d + 100*c.d + 1000*e.d + 10000*f.d AS n FROM test_digits a, test_digits b, test_digits c, test_digits e, test_digits f WHERE f.d < 5) numbers";
	$limit   = "WHERE n < {$count} ORDER BY n";
	foreach (
		array(
			"INSERT INTO {$wpdb->posts} ({$post[0]}) SELECT {$post[1]} FROM {$numbers} JOIN {$wpdb->posts} t ON t.ID = {$first} {$limit}",
			"INSERT INTO {$prefix}article_details ({$details[0]}) SELECT {$details[1]} FROM {$numbers} JOIN {$prefix}article_details t ON t.id = {$first} {$limit}",
			"INSERT INTO {$prefix}article_bylines (article_id, author_profile_id, credit_role, position) SELECT {$start} + n, {$author} + FLOOR(POW(RAND(n + 7), 2) * 400), 'reporter', 0 FROM {$numbers} {$limit}",
			"INSERT IGNORE INTO {$wpdb->term_relationships} (object_id, term_taxonomy_id, term_order) SELECT {$start} + n, {$section}, 0 FROM {$numbers} {$limit}",
			"INSERT IGNORE INTO {$wpdb->term_relationships} (object_id, term_taxonomy_id, term_order) SELECT {$start} + n, {$topic}, 0 FROM {$numbers} {$limit}",
			"INSERT IGNORE INTO {$prefix}article_terms (term_id, published_at, article_id) SELECT {$section}, {$moment}, {$start} + n FROM {$numbers} WHERE n < {$count} AND {$status} = 'publish'",
			"INSERT IGNORE INTO {$prefix}article_terms (term_id, published_at, article_id) SELECT {$topic}, {$moment}, {$start} + n FROM {$numbers} WHERE n < {$count} AND {$status} = 'publish'",
			"INSERT INTO {$prefix}article_search (article_id, published_at, search_text) SELECT {$start} + n, {$moment}, CONCAT(' ', {$words}, ' word', n % 50000, ' theme', n % 333, 'x') FROM {$numbers} WHERE n < {$count} AND {$status} = 'publish'",
		) as $query
	) {
		$wpdb->query( $query );
		if ( $wpdb->last_error ) {
			WP_CLI::error( $wpdb->last_error );
		}
	}
}
$wpdb->query( "UPDATE {$wpdb->term_taxonomy} x SET x.count = (SELECT COUNT(*) FROM {$wpdb->term_relationships} r WHERE r.term_taxonomy_id = x.term_taxonomy_id)" );
$wpdb->query( 'DROP TABLE test_digits' );
$wpdb->query( "ANALYZE TABLE {$wpdb->posts}, {$wpdb->term_relationships}, {$prefix}article_details, {$prefix}article_bylines, {$prefix}article_terms, {$prefix}article_search" );
clean_taxonomy_cache( 'category' );
clean_taxonomy_cache( 'post_tag' );
wp_cache_flush();
echo 'OK ' . (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$prefix}article_details" ) . " articles\n";
