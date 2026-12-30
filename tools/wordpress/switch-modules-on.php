<?php
/**
 * Switches on every module, also those that a new newspaper switches on later.
 * Run with "wp eval-file".
 *
 * @package Pressylo
 */

use Pressylo\Core\Plugin;
use Pressylo\Extension\ModuleRegistry;
use Pressylo\Platform\Data\DatabaseUpdater;

$pressylo_modules = Plugin::get_container()->get( ModuleRegistry::class );
foreach ( $pressylo_modules->get_all() as $pressylo_key => $pressylo_module ) {
	if ( ! $pressylo_module->is_core() ) {
		$pressylo_modules->set_enabled( $pressylo_key, true );
	}
}
Plugin::get_container()->get( DatabaseUpdater::class )->update( true );

// Readers can make an account.
update_option( 'users_can_register', '1' );
