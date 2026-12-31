<?php
/**
 * Measures the lists of the Newsroom and the pages of readers on a site with
 * very many articles, against the limits of the plan.
 *
 * wp eval-file measure-articles.php <report.md>
 *
 * @package Pressylo
 */

use Pressylo\Core\Plugin;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Actions\ActionRunner;

// phpcs:disable WordPress.DB, WordPress.WP.AlternativeFunctions -- Measures a test site.
global $wpdb;
wp_set_current_user( 1 );
$runner  = Plugin::get_container()->get( ActionRunner::class );
$actor   = Actor::for_user( 1, Surface::Newsroom );
$section = (int) get_term_by( 'name', 'Section 1', 'category' )->term_id;
$small   = (int) get_term_by( 'name', 'Section 55', 'category' )->term_id;
$topic   = (int) get_term_by( 'name', 'Topic 1', 'post_tag' )->term_id;
$author  = $wpdb->get_row( "SELECT id, slug FROM {$wpdb->prefix}pressylo_author_profiles WHERE slug = 'author-1'" );
$newest  = (int) $wpdb->get_var( "SELECT MAX(id) FROM {$wpdb->prefix}pressylo_article_details WHERE stage = 'published'" );
$lists   = array(
	'Articles, last changed'      => array( 'articles.list_articles', array() ),
	'Articles, newest published'  => array( 'articles.list_articles', array( 'sort' => '-published' ) ),
	'Articles of a large section' => array( 'articles.list_articles', array( 'filter' => array( 'section_id' => $section ) ) ),
	'Articles of a small section' => array( 'articles.list_articles', array( 'filter' => array( 'section_id' => $small ) ) ),
	'Articles of a topic'         => array( 'articles.list_articles', array( 'filter' => array( 'topic_id' => $topic ) ) ),
	'Articles in copy edit'       => array( 'articles.list_articles', array( 'filter' => array( 'stage' => 'copy_edit' ) ) ),
	'Articles, search'            => array( 'articles.list_articles', array( 'filter' => array( 'search' => 'River 4000' ) ) ),
	'Search for everything'       => array( 'platform.search_records', array( 'text' => 'Harvest' ) ),
	'Board'                       => array( 'workflow.get_workflow_board', array() ),
	'Inbox'                       => array( 'workflow.list_inbox_items', array() ),
	'Authors'                     => array( 'authors.list_author_profiles', array() ),
	'One article'                 => array( 'articles.get_article', array( 'article_id' => $newest ) ),
);
$pages   = array(
	'Front page'            => home_url( '/' ),
	'Section, large'        => get_category_link( $section ),
	'Section, page 30'      => get_category_link( $section ) . 'page/30/',
	'Topic'                 => get_term_link( $topic, 'post_tag' ),
	'Author'                => pressylo_get_byline( $newest )[0]['url'] ?? '',
	'Article'               => get_permalink( $newest ),
	'Search, frequent word' => home_url( '/?s=River' ),
	'Search, rare word'     => home_url( '/?s=word49999' ),
	'Latest'                => pressylo_get_page_url( 'latest' ),
	'News sitemap'          => home_url( '/news-sitemap.xml' ),
	'Feed'                  => get_feed_link(),
);
// For the questions behind a slow answer.
define( 'SAVEQUERIES', true );
$slow    = array();
$lines   = array( '| What | First | Middle | 95% | Limit | Queries | |', '|---|---|---|---|---|---|---|' );
// The first answer after all caches were emptied may take a second. Of the others, 95% must be fast.
$failed  = 0;
$note    = static function ( string $name, array $times, int $limit, string $queries, array $saved, string $problem = '' ) use ( &$lines, &$failed, &$slow ): void {
	$first = array_shift( $times );
	sort( $times );
	$last    = $times[ (int) floor( 0.95 * ( count( $times ) - 1 ) ) ];
	$is_good = '' === $problem && $last <= $limit && $first <= 1000;
	$failed += $is_good ? 0 : 1;
	if ( ! $is_good ) {
		$slow[ $name ] = $saved;
	}
	$lines[] = sprintf( '| %s | %d ms | %d ms | %d ms | %d ms | %s | %s |', $name, $first, $times[ intdiv( count( $times ), 2 ) ], $last, $limit, $queries, $is_good ? 'ok' : '**' . ( $problem ? $problem : 'too slow' ) . '**' );
};

foreach ( $lists as $name => list( $action, $input ) ) {
	$times   = array();
	$queries = 0;
	$saved   = array();
	$problem = '';
	for ( $run = 0; $run < 21; $run++ ) {
		wp_cache_flush();
		$wpdb->queries = array();
		$before        = $wpdb->num_queries;
		$started       = hrtime( true );
		try {
			$runner->run( $action, $input, $actor );
		} catch ( Throwable $error ) {
			$problem = $error->getMessage();
		}
		$times[] = ( hrtime( true ) - $started ) / 1e6;
		if ( $wpdb->num_queries - $before > $queries ) {
			$queries = $wpdb->num_queries - $before;
			$saved   = $wpdb->queries;
		}
	}
	$note( $name, $times, 300, (string) $queries, $saved, $queries > 25 && '' === $problem ? "{$queries} queries" : $problem );
}
// The server reads all files of PHP once.
wp_remote_get( home_url( '/?p=999999999' ), array( 'timeout' => 60 ) );
foreach ( array_filter( $pages ) as $name => $address ) {
	$times   = array();
	$problem = '';
	$saved   = array();
	for ( $run = 0; $run < 21; $run++ ) {
		$started = hrtime( true );
		$answer  = wp_remote_get(
			$address,
			array(
				'timeout' => 60,
				'headers' => 0 === $run ? array( 'X-Note-Queries' => '1' ) : array(),
			)
		);
		$times[] = ( hrtime( true ) - $started ) / 1e6;
		if ( 200 !== wp_remote_retrieve_response_code( $answer ) ) {
			$problem = is_wp_error( $answer ) ? $answer->get_error_message() : 'status ' . wp_remote_retrieve_response_code( $answer ) . ' ' . substr( trim( (string) preg_replace( '/\s+/', ' ', wp_strip_all_tags( wp_remote_retrieve_body( $answer ) ) ) ), -200 );
			break;
		}
		if ( 0 === $run && is_file( ABSPATH . 'queries.json' ) ) {
			$saved = json_decode( file_get_contents( ABSPATH . 'queries.json' ), true );
			unlink( ABSPATH . 'queries.json' );
		}
	}
	// Too few answers to compare.
	$times = count( $times ) < 2 ? array( $times[0], $times[0] ) : $times;
	// A full-text search may take a second. Its result is kept.
	$note( $name, $times, str_starts_with( $name, 'Search' ) ? 1000 : 300, '', $saved, $problem );
}
file_put_contents( $args[0], implode( "\n", $lines ) . "\n" );
echo implode( "\n", $lines ) . "\n";

/**
 * Prints the slowest queries, and those that come again and again.
 *
 * @param string                                  $name    What was measured.
 * @param list<array{0: string, 1: float, 2: string}> $queries From WordPress.
 */
$explain = static function ( string $name, array $queries ): void {
	$kinds = array();
	foreach ( $queries as list( $text, $seconds, $callers ) ) {
		$kind             = (string) preg_replace( array( '/\\s+/', "/'[^']*'/", '/\\d+/', '/(, ?(\\?|N))+/' ), array( ' ', '?', 'N', ', …' ), $text );
		$kinds[ $kind ] ??= array( 0, 0.0, implode( ' < ', array_slice( array_reverse( explode( ', ', $callers ) ), 0, 5 ) ) );
		++$kinds[ $kind ][0];
		$kinds[ $kind ][1] += $seconds * 1000;
	}
	uasort( $kinds, static fn( array $one, array $two ): int => $two[1] <=> $one[1] );
	echo "\n## {$name}: " . count( $queries ) . " queries\n";
	$position = 0;
	foreach ( $kinds as $kind => list( $count, $time, $callers ) ) {
		if ( ( ++$position <= 4 && $time > 5 ) || $count > 2 ) {
			printf( "%d x, %d ms: %s\n    %s\n", $count, $time, substr( $kind, 0, 420 ), $callers );
		}
	}
};
foreach ( $slow as $name => $queries ) {
	$explain( $name, $queries );
}
if ( $failed ) {
	WP_CLI::error( "{$failed} are too slow or do not work." );
}
