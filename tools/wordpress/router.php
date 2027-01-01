<?php
/**
 * For the small server of PHP in tests: files as they are, all else to
 * WordPress.
 *
 * @package Pressylo
 */

// phpcs:disable -- Runs before WordPress, only in tests.
$path = parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH );
if ( '/' !== $path && file_exists( $_SERVER['DOCUMENT_ROOT'] . $path ) ) {
	return false;
}
// WP Fastest Cache lets the web server show its files. This is what its rules in .htaccess do.
$kept = $_SERVER['DOCUMENT_ROOT'] . '/wp-content/cache/all' . $path . '/index.html';
if ( 'GET' === $_SERVER['REQUEST_METHOD'] && empty( $_SERVER['QUERY_STRING'] ) && empty( $_COOKIE ) && ! str_contains( $path, '..' ) && is_file( $kept ) ) {
	header( 'Content-Type: text/html; charset=UTF-8' );
	readfile( $kept );
	return true;
}
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF']    = '/index.php';
require $_SERVER['DOCUMENT_ROOT'] . '/index.php';
