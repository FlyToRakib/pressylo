<?php
/**
 * Fills a test site with the people and numbers of a very large newspaper:
 * staff, readers, subscribers, devices for push, running campaigns, and years
 * of the audit log. One row of each is made by the product, and the database
 * copies it.
 *
 * wp eval-file fill-people.php [<entries of the audit log>]
 *
 * @package Pressylo
 */

use Pressylo\Core\Plugin;
use Pressylo\Platform\Push\PushSubscriptionRepository;

// phpcs:disable WordPress.DB -- Fast work on a test site, with numbers and names from here only.
global $wpdb;
$entries = (int) ( $args[0] ?? 10000000 );
$prefix  = $wpdb->prefix . 'pressylo_';
$run     = static function ( string $query ) use ( $wpdb ): void {
	$wpdb->query( $query );
	if ( $wpdb->last_error ) {
		WP_CLI::error( $wpdb->last_error );
	}
};
$copy    = static function ( string $table, array $changes ) use ( $wpdb ): array {
	$columns = array_diff( $wpdb->get_col( "SHOW COLUMNS FROM {$table}" ), array( 'id' ) );
	return array( implode( ', ', $columns ), implode( ', ', array_map( static fn( string $column ): string => $changes[ $column ] ?? "t.{$column}", $columns ) ) );
};
$run( "SET SESSION sql_mode = '', unique_checks = 0, foreign_key_checks = 0" );
$run( 'CREATE TABLE test_digits (d INT PRIMARY KEY)' );
$run( 'INSERT INTO test_digits VALUES (0),(1),(2),(3),(4),(5),(6),(7),(8),(9)' );
$numbers = static fn( int $from, int $until ): string => "(SELECT n FROM (SELECT {$from} + a.d + 10*b.d + 100*c.d + 1000*e.d + 10000*f.d AS n FROM test_digits a, test_digits b, test_digits c, test_digits e, test_digits f) hundred_thousand WHERE n < {$until}) numbers";

// 500 people of the staff and 200,000 readers.
$people = static function ( string $name, string $role, int $count ) use ( $wpdb, $run, $numbers ): int {
	$start = (int) $wpdb->get_var( "SELECT MAX(ID) FROM {$wpdb->users}" ) + 1;
	for ( $from = 0; $from < $count; $from += 100000 ) {
		$rows = $numbers( $from, $count );
		$run( "INSERT INTO {$wpdb->users} (ID, user_login, user_pass, user_nicename, user_email, user_url, user_registered, user_activation_key, user_status, display_name) SELECT {$start} + n, CONCAT('{$name}-', n), '', CONCAT('{$name}-', n), CONCAT('{$name}-', n, '@example.com'), '', UTC_TIMESTAMP() - INTERVAL n MINUTE, '', 0, CONCAT('{$name} ', n) FROM {$rows}" );
		$run( $wpdb->prepare( "INSERT INTO {$wpdb->usermeta} (user_id, meta_key, meta_value) SELECT {$start} + n, %s, %s FROM {$rows}", $wpdb->get_blog_prefix() . 'capabilities', serialize( array( "pressylo_{$role}" => true ) ) ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- As WordPress keeps it.
	}
	return $start;
};
$people( 'reporter', 'reporter', 500 );
$first_reader = $people( 'reader', 'reader', 200000 );
for ( $from = 0; $from < 200000; $from += 100000 ) {
	$run( "INSERT INTO {$prefix}readers (user_id, status, created_at, last_visit_at) SELECT {$first_reader} + n, IF( n % 50 = 0, 'suspended', 'active' ), UTC_TIMESTAMP() - INTERVAL n MINUTE, UTC_TIMESTAMP() - INTERVAL n % 9000 MINUTE FROM " . $numbers( $from, 200000 ) );
}

// 100,000 subscribers of the first newsletter.
$newsletter = (int) $wpdb->get_var( "SELECT MIN(id) FROM {$prefix}newsletters" );
$last       = (int) $wpdb->get_var( "SELECT COALESCE( MAX(id), 0 ) FROM {$prefix}subscribers" ) + 1;
$run( "INSERT INTO {$prefix}subscribers (id, email, email_hash, user_id, name, language, status, confirmed_at, consent_text, created_at) SELECT {$last} + n, CONCAT('subscriber-', n, '@example.com'), SHA2( CONCAT('subscriber-', n, '@example.com'), 256 ), 0, CONCAT('Subscriber ', n), 'en_US', IF( n % 40 = 0, 'left', 'active' ), UTC_TIMESTAMP(), 'Yes', UTC_TIMESTAMP() - INTERVAL n MINUTE FROM " . $numbers( 0, 100000 ) );
$run( "INSERT INTO {$prefix}subscriptions (newsletter_id, subscriber_id, status, waiting_issue_id, changed_at) SELECT {$newsletter}, {$last} + n, IF( n % 40 = 0, 'left', 'active' ), 0, UTC_TIMESTAMP() FROM " . $numbers( 0, 100000 ) );

// 100,000 devices. They have the same keys, and each message is still encrypted alone.
$pair   = openssl_pkey_new(
	array(
		'curve_name'       => 'prime256v1',
		'private_key_type' => OPENSSL_KEYTYPE_EC,
	)
);
$point  = openssl_pkey_get_details( $pair )['ec'];
$encode = static fn( string $bytes ): string => rtrim( strtr( base64_encode( $bytes ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Keys of browsers look so.
$keys   = Plugin::get_container()->get( PushSubscriptionRepository::class )->seal( $encode( "\x04" . str_pad( $point['x'], 32, "\0", STR_PAD_LEFT ) . str_pad( $point['y'], 32, "\0", STR_PAD_LEFT ) ), $encode( random_bytes( 16 ) ) );
$run( $wpdb->prepare( "INSERT INTO {$prefix}push_subscriptions (endpoint, endpoint_hash, keys_encrypted, audience, wants_breaking, language, last_seen_at) SELECT CONCAT('https://updates.push.services.mozilla.com/wpush/v2/', n), SHA2( CONCAT('device-', n), 256 ), %s, 'reader', 1, 'en_US', UTC_TIMESTAMP() FROM ", $keys ) . $numbers( 0, 100000 ) );

// 1,000 running campaigns. Each has one place and one picture of the first one.
$campaign = (int) $wpdb->get_var( "SELECT MIN(id) FROM {$prefix}ad_campaigns WHERE status = 'running'" );
if ( ! $campaign ) {
	WP_CLI::error( 'There is no running campaign to copy.' );
}
$start = (int) $wpdb->get_var( "SELECT MAX(id) FROM {$prefix}ad_campaigns" ) + 1;
list( $columns, $values ) = $copy(
	"{$prefix}ad_campaigns",
	array(
		'name'          => "CONCAT('Campaign ', n)",
		'priority_tier' => "ELT( 1 + n % 3, 'sponsorship', 'standard', 'house' )",
	)
);
$run( "INSERT INTO {$prefix}ad_campaigns (id, {$columns}) SELECT {$start} + n, {$values} FROM " . $numbers( 0, 1000 ) . " JOIN {$prefix}ad_campaigns t ON t.id = {$campaign}" );
foreach ( array( 'ad_campaign_slots', 'ad_creatives' ) as $table ) {
	list( $columns, $values ) = $copy( "{$prefix}{$table}", array( 'campaign_id' => "{$start} + n" ) );
	$count                    = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$prefix}{$table} WHERE campaign_id = {$campaign}" );
	$run( "INSERT INTO {$prefix}{$table} ({$columns}) SELECT {$values} FROM " . $numbers( 0, 1000 ) . " JOIN ( SELECT one.*, ROW_NUMBER() OVER ( ORDER BY campaign_id ) - 1 AS place FROM {$prefix}{$table} one WHERE campaign_id = {$campaign} ) t ON t.place = n % {$count}" );
}

// Years of the audit log.
$entry = (int) $wpdb->get_var( "SELECT MAX(id) FROM {$prefix}audit_log_entries" );
list( $columns, $values ) = $copy(
	"{$prefix}audit_log_entries",
	array(
		'entry_group' => "ELT( 1 + n % 10, 'security', 'money', 'administration', 'editorial', 'editorial', 'editorial', 'editorial', 'editorial', 'editorial', 'editorial' )",
		'actor_id'    => '1 + n % 500',
		'action'      => "ELT( 1 + n % 5, 'articles.update_article', 'articles.publish_article', 'articles.create_article', 'platform.update_settings', 'accounts.sign_in' )",
		'record_type' => "'article'",
		'record_id'   => '1 + n % 900000',
		'request_id'  => 'LPAD( HEX( n ), 16, 0 )',
		'created_at'  => "UTC_TIMESTAMP() - INTERVAL ( {$entries} - n ) * 30 SECOND",
	)
);
for ( $from = 0; $from < $entries; $from += 100000 ) {
	$run( "INSERT INTO {$prefix}audit_log_entries ({$columns}) SELECT {$values} FROM " . $numbers( $from, $entries ) . " JOIN {$prefix}audit_log_entries t ON t.id = {$entry}" );
}
$run( 'DROP TABLE test_digits' );
$run( "ANALYZE TABLE {$wpdb->users}, {$wpdb->usermeta}, {$prefix}readers, {$prefix}subscribers, {$prefix}subscriptions, {$prefix}push_subscriptions, {$prefix}ad_campaigns, {$prefix}ad_creatives, {$prefix}audit_log_entries" );
wp_cache_flush();
foreach ( array( 'readers', 'subscribers', 'push_subscriptions', 'ad_campaigns', 'audit_log_entries' ) as $table ) {
	echo 'OK ' . (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$prefix}{$table}" ) . " {$table}\n";
}
