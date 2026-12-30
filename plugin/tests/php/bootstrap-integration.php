<?php
/**
 * Integration tests run inside a real WordPress, on a test site only.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

// WordPress accepts hooks that wait for it. The sample module comes like an add-on.
$GLOBALS['wp_filter']['pressylo_register_modules'][10]['tests'] = array(
	'function'      => static fn( Pressylo\Extension\ModuleRegistry $modules ) => Pressylo\Tests\Integration\Sample\SampleModule::add_all( $modules ),
	'accepted_args' => 1,
);

require_once dirname( __DIR__, 3 ) . '/site/wp-load.php';

if ( 'local' !== wp_get_environment_type() ) {
	fwrite( STDERR, "These tests change data and only run on a test site.\n" );
	exit( 1 );
}
