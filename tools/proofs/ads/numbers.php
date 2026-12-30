<?php
/**
 * Adds up what browsers have sent, and prints it. Used by "wp eval-file".
 *
 * @package Pressylo
 */

use Pressylo\Core\Plugin;
use Pressylo\Modules\Analytics\VisitProcessor;

global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- A single look, only in this proof.
$waiting = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $wpdb->prefix . 'pressylo_metric_events' ) );
Plugin::get_container()->get( VisitProcessor::class )->run();
// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- A single look, only in this proof.
$numbers = $wpdb->get_row( $wpdb->prepare( 'SELECT SUM(loaded_count) AS loaded, SUM(viewable_count) AS viewable, SUM(click_count) AS clicks FROM %i', $wpdb->prefix . 'pressylo_ad_daily_stats' ) );
echo wp_json_encode( array( 'messages' => $waiting ) + (array) $numbers );
