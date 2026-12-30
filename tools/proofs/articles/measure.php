<?php
/**
 * Measures every list that Pressylo plans, with one million articles.
 * A list fails above 50 ms or when it reads far more rows than it shows.
 *
 * Usage: php measure.php <database>
 *
 * @package Pressylo
 */

declare( strict_types=1 );

mysqli_report( MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT );
$db = new mysqli( '127.0.0.1', 'root', 'root', $argv[1] );
$db->set_charset( 'utf8mb4' );

$details = 'wp_pressylo_article_details';
$columns = 'SELECT d.article_id, d.stage, d.main_section_id, d.published_at, d.due_at, p.post_title, p.post_author FROM ';
$list    = static fn( string $where, string $order, int $limit = 50 ): string => "$columns (SELECT article_id FROM $details WHERE $where ORDER BY $order LIMIT $limit) ids JOIN $details d ON d.article_id = ids.article_id JOIN wp_posts p ON p.ID = ids.article_id ORDER BY " . preg_replace( '/\b(published_at|due_at|updated_at|article_id)\b/', 'd.$1', $order );
$newest  = 'published_at DESC, article_id DESC';

$one_of = static function ( array $sections, string $order, int $limit ) use ( $columns, $details ): string {
	$parts = array_map( static fn( int $id ): string => "(SELECT article_id, published_at FROM $details WHERE main_section_id = $id AND post_status = 'publish' ORDER BY $order LIMIT $limit)", $sections );
	return "$columns (SELECT article_id FROM (" . implode( ' UNION ALL ', $parts ) . ") one ORDER BY $order LIMIT $limit) ids JOIN $details d ON d.article_id = ids.article_id JOIN wp_posts p ON p.ID = ids.article_id ORDER BY d.published_at DESC, d.article_id DESC";
};

$queries = array(
	'Published, newest'                       => fn( $n ) => $list( "post_status = 'publish'", $newest ),
	'Published, page far back (cursor)'       => fn( $n ) => $list( "post_status = 'publish' AND (published_at < '2019-0" . ( 1 + $n % 9 ) . "-01' OR (published_at = '2019-0" . ( 1 + $n % 9 ) . "-01' AND article_id < 90000)) AND published_at <= '2019-0" . ( 1 + $n % 9 ) . "-01'", $newest ),
	'Section, newest (large)'                 => fn( $n ) => $list( 'main_section_id = ' . ( 1 + $n % 3 ) . " AND post_status = 'publish'", $newest ),
	'Section, newest (small)'                 => fn( $n ) => $list( 'main_section_id = ' . ( 40 + $n ) . " AND post_status = 'publish'", $newest ),
	'Five sections of one editor'             => fn( $n ) => $one_of( array( 1, 2, 3, 10 + $n, 40 ), $newest, 50 ),
	'Own work, open'                          => fn( $n ) => $list( 'author_id = ' . ( 2 + $n * 7 ) . " AND stage IN ('writing','returned','section_edit','copy_edit','fact_check','legal_review','ready','scheduled')", 'updated_at DESC, article_id DESC' ),
	'Own work, published'                     => fn( $n ) => $list( 'author_id = ' . ( 2 + $n * 7 ) . " AND stage = 'published'", $newest ),
	'Queue of a stage, by due time'           => fn( $n ) => $list( "stage = '" . array( 'copy_edit', 'section_edit', 'fact_check' )[ $n % 3 ] . "'", 'due_at' ),
	'Queue of a stage, one desk'              => fn( $n ) => $list( "stage = 'copy_edit' AND desk_id = " . ( 1 + $n % 12 ), 'due_at' ),
	'Numbers on the board'                    => fn( $n ) => "SELECT stage, COUNT(*) FROM $details WHERE stage IN ('writing','returned','section_edit','copy_edit','fact_check','legal_review','ready','scheduled') GROUP BY stage",
	'Scheduled'                               => fn( $n ) => $list( "post_status = 'future'", 'published_at' ),
	'Old articles to review'                  => fn( $n ) => $list( 'needs_review = 1', 'published_at' ),
	'Embargo ends'                            => fn( $n ) => "SELECT article_id FROM $details WHERE embargo_until <= '2017-02-01' LIMIT 100",
	'Expires'                                 => fn( $n ) => "SELECT article_id FROM $details WHERE expires_at BETWEEN '2020-01-0" . ( 1 + $n % 9 ) . "' AND '2020-01-0" . ( 1 + $n % 9 ) . "' + INTERVAL 1 HOUR LIMIT 100",
	'All, last changed first'                 => fn( $n ) => $list( '1 = 1', 'updated_at DESC, article_id DESC' ),
	'Articles of an author page'              => fn( $n ) => "$columns (SELECT b.article_id FROM wp_pressylo_article_bylines b JOIN $details x ON x.article_id = b.article_id WHERE b.author_profile_id = " . ( 1 + $n * 3 ) . " AND x.post_status = 'publish' ORDER BY b.article_id DESC LIMIT 20) ids JOIN $details d ON d.article_id = ids.article_id JOIN wp_posts p ON p.ID = ids.article_id",
	'Sitemap, 1000 addresses'                 => fn( $n ) => "SELECT article_id, published_at FROM $details WHERE post_status = 'publish' AND published_at < '20" . ( 18 + $n % 8 ) . "-06-01' ORDER BY published_at DESC LIMIT 1000",
	'Openings of an article (by address)'     => fn( $n ) => "SELECT p.*, d.* FROM wp_posts p JOIN $details d ON d.article_id = p.ID WHERE p.post_name = 'article-" . ( $n * 47123 ) . "' AND p.post_type = 'post'",
	'WordPress: front page'                   => fn( $n ) => "SELECT ID FROM wp_posts WHERE post_type = 'post' AND post_status = 'publish' ORDER BY post_date DESC LIMIT 0, 10",
	'WordPress: large section'                => fn( $n ) => 'SELECT p.ID FROM wp_posts p LEFT JOIN wp_term_relationships t ON p.ID = t.object_id WHERE t.term_taxonomy_id IN (' . ( 1 + $n % 3 ) . ") AND p.post_type = 'post' AND p.post_status = 'publish' GROUP BY p.ID ORDER BY p.post_date DESC LIMIT 0, 10",
	'WordPress: large topic'                  => fn( $n ) => 'SELECT p.ID FROM wp_posts p LEFT JOIN wp_term_relationships t ON p.ID = t.object_id WHERE t.term_taxonomy_id IN (' . ( 100 + $n % 3 ) . ") AND p.post_type = 'post' AND p.post_status = 'publish' GROUP BY p.ID ORDER BY p.post_date DESC LIMIT 0, 10",
	'WordPress: small topic'                  => fn( $n ) => 'SELECT p.ID FROM wp_posts p LEFT JOIN wp_term_relationships t ON p.ID = t.object_id WHERE t.term_taxonomy_id IN (' . ( 400 + $n ) . ") AND p.post_type = 'post' AND p.post_status = 'publish' GROUP BY p.ID ORDER BY p.post_date DESC LIMIT 0, 10",
	'WordPress: search'                       => fn( $n ) => "SELECT ID FROM wp_posts WHERE (post_title LIKE '%সেতু%' OR post_content LIKE '%flood $n%') AND post_type = 'post' AND post_status = 'publish' ORDER BY post_title LIKE '%সেতু%' DESC, post_date DESC LIMIT 0, 10",
);

$version = $db->query( 'SELECT VERSION()' )->fetch_row()[0];
$buffer  = (int) $db->query( 'SELECT @@innodb_buffer_pool_size' )->fetch_row()[0] / 1048576;
$size    = (int) $db->query( "SELECT SUM(data_length + index_length) / 1048576 FROM information_schema.tables WHERE table_schema = DATABASE()" )->fetch_row()[0];
echo "### $version, $size MB of data, $buffer MB of memory for it\n\n| List | Middle | 95% | Rows read | |\n|---|---|---|---|---|\n";
$failed = 0;
foreach ( $queries as $name => $make ) {
	$times = array();
	$read  = 0;
	$runs  = 'WordPress: search' === $name ? 2 : 20;
	for ( $n = 0; $n < $runs; $n++ ) {
		$db->query( 'FLUSH STATUS' );
		$sql     = $make( $n );
		$started = hrtime( true );
		$db->query( $sql )->fetch_all();
		$times[] = ( hrtime( true ) - $started ) / 1e6;
		$rows    = 0;
		foreach ( $db->query( "SHOW SESSION STATUS LIKE 'Handler_read%'" )->fetch_all() as $row ) {
			$rows += (int) $row[1];
		}
		$read = max( $read, $rows );
	}
	sort( $times );
	$high = $times[ (int) ceil( 0.95 * $runs ) - 1 ];
	$ok   = $high <= 50 && $read <= 20000;
	// WordPress's own queries are measured to see what must be replaced.
	$is_ours = ! str_starts_with( $name, 'WordPress' );
	$failed += $is_ours && ! $ok ? 1 : 0;
	printf( "| %s | %.1f ms | %.1f ms | %s | %s |\n", $name, $times[ intdiv( $runs, 2 ) ], $high, number_format( $read ), $ok ? 'ok' : ( $is_ours ? '**too slow**' : 'too slow' ) );
	if ( ! $ok ) {
		foreach ( $db->query( 'EXPLAIN ' . $make( 1 ) )->fetch_all( MYSQLI_ASSOC ) as $row ) {
			fwrite( STDERR, $name . ': ' . json_encode( array_filter( $row ), JSON_UNESCAPED_UNICODE ) . "\n" );
		}
	}
}
echo "\n";
exit( $failed ? 1 : 0 );
