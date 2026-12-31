<?php
/**
 * Measures the lists of the Newsroom and the pages of readers on a very large
 * site, against the limits of the plan: time, queries, slowest query, memory.
 *
 * wp eval-file measure-site.php <articles|people> <report.md>
 *
 * @package Pressylo
 */

use Pressylo\Core\Plugin;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Actions\ActionRunner;
use Pressylo\Platform\Auth\UserSession;
use Pressylo\Platform\Auth\UserSessionRepository;
use Pressylo\Modules\WebPush\PushAudience;
use Pressylo\Modules\WebPush\ReaderPush;

// phpcs:disable WordPress.DB, WordPress.WP.AlternativeFunctions -- Measures a test site.
global $wpdb;
wp_set_current_user( 1 );
list( $what, $report ) = $args;
$runner  = Plugin::get_container()->get( ActionRunner::class );
// Some lists are only for people who are signed in as in a browser.
$_COOKIE[ LOGGED_IN_COOKIE ] = wp_generate_auth_cookie( 1, time() + DAY_IN_SECONDS, 'logged_in', WP_Session_Tokens::get_instance( 1 )->create( time() + DAY_IN_SECONDS ) );
$GLOBALS['wp_rest_auth_cookie'] = true;
Plugin::get_container()->get( UserSessionRepository::class )->update( 1, UserSession::find_current()->id ?? '', array( 'second_step_site_id' => get_current_blog_id() ) );
$actor   = Actor::from_request( Surface::Newsroom );
$changes = array();
if ( 'articles' === $what ) {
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
	$changed = static fn( string $name, int $id, array $input = array() ): array => $runner->run(
		$name,
		$input + array(
			'article_id' => $id,
			'version'    => $runner->run( 'articles.get_article', array( 'article_id' => $id ), $actor )['version'],
		),
		$actor
	);
	$write   = static fn(): int => $runner->run(
		'articles.create_article',
		array(
			'headline'        => 'The new harbour opens in spring',
			'content'         => str_repeat( "<!-- wp:paragraph -->\n<p>The harbour was built in two years, and the first ships arrive in April.</p>\n<!-- /wp:paragraph -->\n\n", 20 ),
			'main_section_id' => $section,
		),
		$actor
	)['id'];
	// Name => limit, what comes before, what is measured.
	$changes = array(
		'Save a draft'       => array( 400, $write, static fn( int $id ): array => $changed( 'articles.update_article', $id, array( 'headline' => 'The new harbour opens in May' ) ) ),
		'Publish an article' => array( 1000, $write, static fn( int $id ): array => $changed( 'articles.publish_article', $id ) ),
	);
} else {
	$lists = array(
		'Staff'                    => array( 'accounts.list_staff_accounts', array() ),
		'Colleagues'               => array( 'accounts.list_colleagues', array() ),
		'Readers'                  => array( 'readers.list_readers', array() ),
		'Readers, search'          => array( 'readers.list_readers', array( 'filter' => array( 'search' => 'reader-150000' ) ) ),
		'Readers in numbers'       => array( 'readers.get_reader_numbers', array() ),
		'Subscribers'              => array( 'newsletters.list_subscribers', array() ),
		'Subscribers, search'      => array( 'newsletters.list_subscribers', array( 'filter' => array( 'search' => 'subscriber-90000@' ) ) ),
		'Newsletters'              => array( 'newsletters.list_newsletters', array() ),
		'Audit log'                => array( 'platform.list_audit_log_entries', array() ),
		'Audit log of a person'    => array( 'platform.list_audit_log_entries', array( 'filter' => array( 'actor_id' => 77 ) ) ),
		'Audit log of an article'  => array(
			'platform.list_audit_log_entries',
			array(
				'filter' => array(
					'record_type' => 'article',
					'record_id'   => 5000,
				),
			),
		),
		'Audit log, only security' => array( 'platform.list_audit_log_entries', array( 'filter' => array( 'entry_group' => 'security' ) ) ),
		'Campaigns'                => array( 'advertising.list_campaigns', array() ),
		'Pictures of campaigns'    => array( 'advertising.list_creatives', array() ),
		'Report of ads'            => array(
			'advertising.get_ad_report',
			array(
				'campaign_id' => (int) $wpdb->get_var( "SELECT MIN(id) FROM {$wpdb->prefix}pressylo_ad_campaigns WHERE status = 'running'" ),
				'from'        => gmdate( 'Y-m-d', time() - 30 * DAY_IN_SECONDS ),
				'until'       => gmdate( 'Y-m-d' ),
			),
		),
		'Audience of push'         => array( 'web_push.get_push_audience', array() ),
	);
	$pages = array(
		'Front page, 1,000 campaigns' => home_url( '/' ),
		'Article, 1,000 campaigns'    => get_permalink( get_posts( 'numberposts=1&orderby=ID&order=ASC' )[0] ),
	);
}
// For the questions behind a slow answer.
define( 'SAVEQUERIES', true );
$slow    = array();
$lines   = array( '| What | First | Middle | 95% | Limit | Queries | Slowest query | Memory | |', '|---|---|---|---|---|---|---|---|---|' );
// The first answer after all caches were emptied may take a second, and the first search among all people three. Of the others, 95% must be fast.
$failed  = 0;
$middle  = static function ( array $values ): float {
	sort( $values );
	return $values[ intdiv( count( $values ), 2 ) ];
};
$note    = static function ( string $name, array $times, int $limit, array $facts, string $problem = '' ) use ( $middle, &$lines, &$failed, &$slow ): void {
	$first = array_shift( $times );
	sort( $times );
	$last    = $times[ (int) floor( 0.95 * ( count( $times ) - 1 ) ) ];
	$slowest = $middle( $facts['slowest'] ? $facts['slowest'] : array( 0 ) );
	$memory  = $facts['memory'] / MB_IN_BYTES;
	$problem = match ( true ) {
		'' !== $problem                      => $problem,
		$last > $limit || $first > ( str_ends_with( $name, 's, search' ) ? 3000 : 1000 ) => 'too slow',
		$facts['queries'] > $facts['most']   => 'too many queries',
		// Counting everybody of a list with 100,000 people reads each of them once.
		$slowest > ( in_array( $name, array( 'Newsletters', 'Audience of push' ), true ) ? 150 : 50 ) => 'slow query',
		$memory > 128                        => 'too much memory',
		default                              => '',
	};
	if ( '' !== $problem ) {
		++$failed;
		$slow[ $name ] = $facts['saved'];
	}
	$lines[] = sprintf( '| %s | %d ms | %d ms | %d ms | %d ms | %d | %.1f ms | %d MB | %s |', $name, $first, $times[ intdiv( count( $times ), 2 ) ], $last, $limit, $facts['queries'], $slowest, $memory, '' === $problem ? 'ok' : "**{$problem}**" );
};
// The slowest query of one request in milliseconds. The full-text search has a limit of its own, and its result is kept.
$find_slowest = static fn( array $queries ): float => 1000 * max( 0, 0, ...array_map( static fn( array $query ): float => str_contains( $query[0], 'MATCH(' ) || str_contains( $query[0], 'LIKE' ) ? 0.0 : (float) $query[1], $queries ) );
$no_facts     = array(
	'queries' => 0,
	'most'    => 25,
	'slowest' => array(),
	'memory'  => 0,
	'saved'   => array(),
);

/**
 * Runs something 21 times with empty caches.
 *
 * @param string       $name    What it is.
 * @param int          $limit   Milliseconds.
 * @param int          $most    Most queries.
 * @param Closure      $work    Is measured.
 * @param Closure|null $prepare Comes before and is not measured.
 */
$measure = static function ( string $name, int $limit, int $most, Closure $work, ?Closure $prepare = null ) use ( $note, $find_slowest, $no_facts, $wpdb ): void {
	$times   = array();
	$problem = '';
	$facts   = array( 'most' => $most ) + $no_facts;
	for ( $run = 0; $run < 21; $run++ ) {
		$given = $prepare ? $prepare() : null;
		wp_cache_flush();
		memory_reset_peak_usage();
		$wpdb->queries = array();
		$before        = $wpdb->num_queries;
		$started       = hrtime( true );
		try {
			$work( $given );
		} catch ( Throwable $error ) {
			$problem = $error->getMessage();
		}
		$times[]            = ( hrtime( true ) - $started ) / 1e6;
		$facts['slowest'][] = $find_slowest( $wpdb->queries );
		$facts['memory']    = max( $facts['memory'], memory_get_peak_usage() );
		if ( $wpdb->num_queries - $before > $facts['queries'] ) {
			$facts['queries'] = $wpdb->num_queries - $before;
			$facts['saved']   = $wpdb->queries;
		}
	}
	$note( $name, $times, $limit, $facts, $problem );
};

foreach ( $lists as $name => list( $action, $input ) ) {
	$measure( $name, 300, 25, static fn(): array => $runner->run( $action, $input, $actor ) );
}
// Reading the version first belongs to it, and publishing tells all other parts.
foreach ( $changes as $name => list( $limit, $prepare, $work ) ) {
	$measure( $name, $limit, 150, $work, $prepare );
}
// The server reads all files of PHP once.
wp_remote_get( home_url( '/?p=999999999' ), array( 'timeout' => 60 ) );
foreach ( array_filter( $pages ) as $name => $address ) {
	$times   = array();
	$problem = '';
	// Without an object cache nothing is kept between two pages. That limit is measured with one, see count-queries.php.
	$facts   = array( 'most' => PHP_INT_MAX ) + $no_facts;
	for ( $run = 0; $run < 21; $run++ ) {
		$started = hrtime( true );
		$answer  = wp_remote_get(
			$address,
			array(
				'timeout' => 60,
				'headers' => $run % 5 ? array() : array( 'X-Note-Queries' => '1' ),
			)
		);
		$times[] = ( hrtime( true ) - $started ) / 1e6;
		if ( 200 !== wp_remote_retrieve_response_code( $answer ) ) {
			$problem = is_wp_error( $answer ) ? $answer->get_error_message() : 'status ' . wp_remote_retrieve_response_code( $answer ) . ' ' . substr( trim( (string) preg_replace( '/\s+/', ' ', wp_strip_all_tags( wp_remote_retrieve_body( $answer ) ) ) ), -200 );
			break;
		}
		if ( is_file( ABSPATH . 'queries.json' ) ) {
			$noted              = json_decode( file_get_contents( ABSPATH . 'queries.json' ), true );
			$facts['slowest'][] = $find_slowest( $noted['queries'] );
			$facts['memory']    = max( $facts['memory'], $noted['memory'] );
			$facts['queries']   = max( $facts['queries'], count( $noted['queries'] ) );
			$facts['saved']     = $facts['saved'] ? $facts['saved'] : $noted['queries'];
			unlink( ABSPATH . 'queries.json' );
		}
	}
	// Too few answers to compare.
	$times = count( $times ) < 2 ? array( $times[0], $times[0] ) : $times;
	// A full-text search may take a second. Its result is kept.
	$note( $name, $times, str_starts_with( $name, 'Search' ) ? 1000 : 300, $facts, $problem );
}
if ( 'people' === $what ) {
	// Breaking news to 100,000 devices. The services answer at once here, so the time of the way comes on top.
	$answer  = array(
		'headers'  => array(),
		'body'     => '',
		'response' => array(
			'code'    => 201,
			'message' => 'Created',
		),
		'cookies'  => array(),
		'filename' => null,
	);
	add_filter( 'pre_http_request', static fn(): array => $answer );
	$push    = Plugin::get_container()->get( ReaderPush::class );
	$message = $push->save(
		array(
			'article_id' => 0,
			'title'      => 'Breaking news',
			'body'       => 'The harbour is closed after a fire',
			'target_url' => '',
			'audience'   => PushAudience::BREAKING,
		),
		1
	);
	$started = hrtime( true );
	$push->send_open( static fn(): bool => false );
	$seconds = ( hrtime( true ) - $started ) / 1e9;
	$sent    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT sent_count FROM {$wpdb->prefix}pressylo_push_messages WHERE id = %d", $message['id'] ) );
	// 50 go out at once, and a service answers in about 150 ms.
	$total   = $seconds + $sent / 50 * 0.15;
	$is_good = $sent >= 100000 && $total <= 600;
	$failed += $is_good ? 0 : 1;
	$lines[] = '';
	$lines[] = sprintf( 'Push: %s devices, own work %d s, with answers after 150 ms %d s in one process, limit 600 s: %s', number_format( $sent ), $seconds, $total, $is_good ? 'ok' : '**too slow**' );
}
file_put_contents( $report, implode( "\n", $lines ) . "\n" );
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
