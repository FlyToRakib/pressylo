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
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF']    = '/index.php';
require $_SERVER['DOCUMENT_ROOT'] . '/index.php';
