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

$page   = static fn( int $term, int $offset ): string => "SELECT p.ID, p.post_title, p.post_date FROM (SELECT article_id FROM wp_pressylo_article_terms WHERE term_id = $term ORDER BY published_at DESC, article_id DESC LIMIT $offset, 20) ids JOIN wp_posts p ON p.ID = ids.article_id";
$search = static fn( string $words ): string => "SELECT article_id FROM wp_pressylo_article_search WHERE MATCH(search_text) AGAINST ('$words' IN BOOLEAN MODE) ORDER BY published_at DESC LIMIT 20";

// A frequent word is found among the newest articles at once. Only when they do not have 20, the full-text index is asked, and then it finds few.
$newest = static fn( string ...$words ): string => 'SELECT article_id FROM (SELECT article_id, published_at, search_text FROM wp_pressylo_article_search ORDER BY published_at DESC, article_id DESC LIMIT 5000) newest WHERE ' . implode( ' AND ', array_map( static fn( string $word ): string => "search_text LIKE '% $word%'", $words ) ) . ' ORDER BY published_at DESC LIMIT 20';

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
	'Section page, page 1'                    => fn( $n ) => $page( 1 + $n % 3, 0 ),
	'Section page, page 200'                  => fn( $n ) => $page( 1 + $n % 3, 4000 ),
	'Topic page, large'                       => fn( $n ) => $page( 100 + $n % 3, 0 ),
	'Topic page, small'                       => fn( $n ) => $page( 400 + $n, 0 ),
	'Two topics at once (related articles)'   => fn( $n ) => "SELECT article_id, MAX(published_at) newest FROM ((SELECT article_id, published_at FROM wp_pressylo_article_terms WHERE term_id = " . ( 100 + $n ) . " ORDER BY published_at DESC LIMIT 30) UNION ALL (SELECT article_id, published_at FROM wp_pressylo_article_terms WHERE term_id = " . ( 400 + $n ) . " ORDER BY published_at DESC LIMIT 30)) both_topics GROUP BY article_id ORDER BY COUNT(*) DESC, newest DESC LIMIT 6",
	'Search: rare word'                       => fn( $n ) => $search( '+word' . ( 100 + $n * 37 ) ),
	'Search: word in 3,000 articles'          => fn( $n ) => $search( '+theme' . ( $n * 7 ) . 'x' ),
	'Search: frequent Bangla word'            => fn( $n ) => $newest( array( 'বন্যা', 'রাষ্ট্রপতি', 'মৃত্যু', 'পেঁয়াজ' )[ $n % 4 ] ),
	'Search: two Bangla words'                => fn( $n ) => $newest( array( 'মৃত্যু', 'রাষ্ট্রপতি' )[ $n % 2 ], array( 'ঢাকা', 'চট্টগ্রাম', 'ময়মনসিংহ' )[ $n % 3 ] ),
	'Search: start of a word'                 => fn( $n ) => $newest( array( 'রাষ্ট্র', 'হাসপা', 'parl' )[ $n % 3 ] ),
	'Search: newest 5,000 without a hit'      => fn( $n ) => $newest( 'nowhere' . $n ),
	'WordPress: front page with number of pages' => fn( $n ) => "SELECT COUNT(*) FROM wp_posts WHERE post_type = 'post' AND post_status = 'publish'",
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
$words  = array();
// Bangla signs belong to their word: a search finds the word and nothing else.
foreach ( array( 'মৃত্যু', 'রাষ্ট্রপতি', 'পেঁয়াজ', 'ঢাকা', 'বন্যা', 'সেতু' ) as $word ) {
	$found = (int) $db->query( "SELECT COUNT(*) FROM wp_pressylo_article_search WHERE MATCH(search_text) AGAINST ('+$word' IN BOOLEAN MODE)" )->fetch_row()[0];
	$right = (int) $db->query( "SELECT COUNT(*) FROM wp_pressylo_article_search WHERE search_text LIKE '%$word%'" )->fetch_row()[0];
	$words[] = "$word: $found of $right" . ( $found === $right ? '' : ' **wrong**' );
}
foreach ( $queries as $name => $make ) {
	$times = array();
	$read  = 0;
	$runs  = str_starts_with( $name, 'WordPress' ) ? 3 : 20;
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
echo "\nFull-text index, articles found: " . implode( ' · ', $words ) . "\n\n";
exit( $failed ? 1 : 0 );
