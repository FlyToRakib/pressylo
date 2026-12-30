<?php
/**
 * Fills a WordPress database with one million articles over ten years.
 * Shares as in a real paper: 97% published, large and small sections.
 *
 * Usage: php fill.php <database> <count>
 *
 * @package Pressylo
 */

declare( strict_types=1 );

mysqli_report( MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT );
$db    = new mysqli( '127.0.0.1', 'root', 'root', $argv[1] );
$count = (int) $argv[2];
$db->set_charset( 'utf8mb4' );
$db->query( "SET SESSION sql_mode = '', unique_checks = 0, foreign_key_checks = 0" );

$db->query(
	"
	CREATE TABLE wp_pressylo_article_details (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
		article_id BIGINT UNSIGNED NOT NULL,
		stage VARCHAR(20) NOT NULL DEFAULT 'writing',
		story_format VARCHAR(20) NOT NULL DEFAULT 'news',
		main_section_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
		desk_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
		post_status VARCHAR(20) NOT NULL DEFAULT 'draft',
		published_at DATETIME NULL,
		author_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
		priority TINYINT UNSIGNED NOT NULL DEFAULT 0,
		due_at DATETIME NULL,
		embargo_until DATETIME NULL,
		expires_at DATETIME NULL,
		is_breaking TINYINT UNSIGNED NOT NULL DEFAULT 0,
		is_exclusive TINYINT UNSIGNED NOT NULL DEFAULT 0,
		is_sponsored TINYINT UNSIGNED NOT NULL DEFAULT 0,
		sponsor_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
		ad_mode VARCHAR(20) NOT NULL DEFAULT 'all',
		has_paid_links TINYINT UNSIGNED NOT NULL DEFAULT 0,
		lead_media LONGTEXT NULL,
		format_fields LONGTEXT NULL,
		search_settings LONGTEXT NULL,
		place_name VARCHAR(190) NOT NULL DEFAULT '',
		kicker VARCHAR(190) NOT NULL DEFAULT '',
		dateline VARCHAR(190) NOT NULL DEFAULT '',
		source_name VARCHAR(190) NOT NULL DEFAULT '',
		front_headline TEXT NULL,
		social_headline TEXT NULL,
		label VARCHAR(20) NOT NULL DEFAULT '',
		word_count INT UNSIGNED NOT NULL DEFAULT 0,
		push_mode VARCHAR(20) NOT NULL DEFAULT 'auto',
		ai_use VARCHAR(20) NOT NULL DEFAULT 'none',
		ai_fields LONGTEXT NULL,
		needs_review TINYINT UNSIGNED NOT NULL DEFAULT 0,
		reviewed_by BIGINT UNSIGNED NOT NULL DEFAULT 0,
		reviewed_at DATETIME NULL,
		updated_public_at DATETIME NULL,
		retracted_at DATETIME NULL,
		lock_version INT UNSIGNED NOT NULL DEFAULT 0,
		created_at DATETIME NOT NULL,
		updated_at DATETIME NOT NULL,
		UNIQUE KEY article_id (article_id),
		KEY stage_due (stage, due_at),
		KEY status_published (post_status, published_at, article_id),
		KEY section_published (main_section_id, post_status, published_at, article_id),
		KEY author_stage (author_id, stage, published_at, article_id),
		KEY updated_at (updated_at, article_id),
		KEY review_published (needs_review, published_at),
		KEY embargo_until (embargo_until),
		KEY expires_at (expires_at)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci
	"
);
$db->query(
	'CREATE TABLE wp_pressylo_article_bylines (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
		article_id BIGINT UNSIGNED NOT NULL,
		author_profile_id BIGINT UNSIGNED NOT NULL,
		credit_role VARCHAR(20) NOT NULL,
		position SMALLINT UNSIGNED NOT NULL,
		UNIQUE KEY article_author (article_id, author_profile_id, credit_role),
		KEY author_article (author_profile_id, article_id)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci'
);

// Numbers 0 to 999,999.
$db->query( 'CREATE TABLE digits (d INT PRIMARY KEY)' );
$db->query( 'INSERT INTO digits VALUES (0),(1),(2),(3),(4),(5),(6),(7),(8),(9)' );

$headline = "CONCAT(ELT(1 + n % 8, 'সেতু', 'রেললাইন', 'বিদ্যালয়', 'River', 'Market', 'Harvest', 'Budget', 'নির্বাচন'), ' ', ELT(1 + n DIV 8 % 7, 'আবার চালু', 'report shows', 'নতুন নিয়ম', 'after the flood', 'opens today', 'নিয়ে আলোচনা', 'in the north'), ' ', n)";
$body     = "CONCAT('<!-- wp:paragraph --><p>', REPEAT('নদীপারের গ্রামে আজ নতুন সেতু চালু হয়েছে। The bridge opened today. ', 25), '</p><!-- /wp:paragraph -->')";
// A small number of sections has most of the articles.
$section = '1 + FLOOR(POW(RAND(n), 3) * 60)';
$status  = "CASE WHEN n % 1000 < 970 OR n < $count - 60000 THEN 'publish' WHEN n % 1000 < 985 THEN 'draft' WHEN n % 1000 < 995 THEN 'pending' ELSE 'future' END";

$step = 50000;
for ( $from = 0; $from < $count; $from += $step ) {
	$numbers = "(SELECT $from + a.d + 10*b.d + 100*c.d + 1000*e.d + 10000*f.d AS n FROM digits a, digits b, digits c, digits e, digits f WHERE f.d < " . $step / 10000 . ') numbers';
	$db->query(
		"INSERT INTO wp_posts (ID, post_author, post_date, post_date_gmt, post_content, post_title, post_excerpt, post_status, post_name, post_type, post_modified, post_modified_gmt, to_ping, pinged, post_content_filtered)
		SELECT 1000 + n, 2 + n % 500, '2017-01-01' + INTERVAL n * 315 SECOND, '2017-01-01' + INTERVAL n * 315 SECOND, $body, $headline, '', $status, CONCAT('article-', n), 'post', '2017-01-01' + INTERVAL n * 315 SECOND, '2017-01-01' + INTERVAL n * 315 SECOND, '', '', '' FROM $numbers ORDER BY n"
	);
}
$db->query(
	"INSERT INTO wp_pressylo_article_details (article_id, stage, story_format, main_section_id, desk_id, post_status, published_at, author_id, priority, due_at, embargo_until, expires_at, needs_review, ad_mode, updated_at, created_at)
	SELECT ID, CASE post_status WHEN 'publish' THEN 'published' WHEN 'future' THEN 'scheduled' WHEN 'draft' THEN ELT(1 + ID % 3, 'writing', 'returned', 'spiked') ELSE ELT(1 + ID % 5, 'section_edit', 'copy_edit', 'fact_check', 'legal_review', 'ready') END,
	ELT(1 + ID % 20, 'video', 'gallery', 'opinion', 'live', 'news', 'news', 'news', 'news', 'news', 'news', 'news', 'news', 'news', 'news', 'news', 'news', 'news', 'news', 'news', 'news'),
	" . str_replace( 'RAND(n)', 'RAND(ID)', $section ) . ", 1 + ID % 12, post_status, IF(post_status IN ('publish','future'), post_date_gmt, NULL), post_author, ID % 3, IF(post_status IN ('draft','pending'), post_date_gmt + INTERVAL 1 DAY, NULL),
	IF(ID % 5000 = 0 AND post_status = 'pending', post_date_gmt + INTERVAL 2 DAY, NULL), IF(ID % 2000 = 0, post_date_gmt + INTERVAL 30 DAY, NULL), ID % 3000 = 0, 'all', post_modified_gmt, post_date_gmt
	FROM wp_posts WHERE post_type = 'post' AND ID >= 1000"
);
$db->query( "INSERT INTO wp_pressylo_article_bylines (article_id, author_profile_id, credit_role, position) SELECT article_id, 1 + FLOOR(POW(RAND(article_id + 7), 2) * 400), 'author', 1 FROM wp_pressylo_article_details" );
// Section, one large topic group and one small one: three terms for each article.
foreach ( array( 'main_section_id', '100 + FLOOR(POW(RAND(article_id + 1), 3) * 140)', '300 + article_id % 20000' ) as $term ) {
	$db->query( "INSERT IGNORE INTO wp_term_relationships (object_id, term_taxonomy_id) SELECT article_id, $term FROM wp_pressylo_article_details" );
}
// Published articles by section and topic, in the order in which pages show them.
$db->query(
	'CREATE TABLE wp_pressylo_article_terms (
		term_id BIGINT UNSIGNED NOT NULL,
		published_at DATETIME NOT NULL,
		article_id BIGINT UNSIGNED NOT NULL,
		PRIMARY KEY (term_id, published_at, article_id),
		KEY article_id (article_id)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci'
);
$db->query( "INSERT INTO wp_pressylo_article_terms (term_id, published_at, article_id) SELECT t.term_taxonomy_id, d.published_at, d.article_id FROM wp_term_relationships t JOIN wp_pressylo_article_details d ON d.article_id = t.object_id WHERE d.post_status = 'publish' ORDER BY 1, 2, 3" );
// What readers search: headline, standfirst and names of the topics.
$db->query(
	'CREATE TABLE wp_pressylo_article_search (
		article_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
		published_at DATETIME NOT NULL,
		search_text TEXT NOT NULL,
		KEY published_at (published_at, article_id)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci'
);
$db->query( "INSERT INTO wp_pressylo_article_search (article_id, published_at, search_text) SELECT ID, post_date_gmt, CONCAT(' ', post_title, ' ', ELT(1 + ID % 9, 'কৃষক ধান বন্যা', 'শিক্ষক পরীক্ষা ফলাফল', 'মৃত্যু হাসপাতাল', 'cricket final captain', 'parliament budget debate', 'রাষ্ট্রপতি ভাষণ', 'storm warning coast', 'বাজার দাম পেঁয়াজ', 'library children books'), ' ', ELT(1 + ID % 11, 'ঢাকা', 'চট্টগ্রাম', 'রাজশাহী', 'London', 'খুলনা', 'সিলেট', 'বরিশাল', 'Paris', 'রংপুর', 'ময়মনসিংহ', 'কুমিল্লা'), ' word', ID % 50000, ' theme', ID % 333, 'x') FROM wp_posts WHERE post_type = 'post' AND post_status = 'publish' AND ID >= 1000 ORDER BY ID" );
$started = microtime( true );
$db->query( 'ALTER TABLE wp_pressylo_article_search ADD FULLTEXT KEY search_text (search_text)' );
printf( "Search index made in %d s\n", microtime( true ) - $started );
$db->query( 'DROP TABLE digits' );
$db->query( 'ANALYZE TABLE wp_posts, wp_term_relationships, wp_pressylo_article_details, wp_pressylo_article_bylines' );
$row = $db->query( 'SELECT COUNT(*) FROM wp_pressylo_article_details' )->fetch_row();
echo "$row[0] articles\n";
