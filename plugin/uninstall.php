<?php
/**
 * Runs when somebody deletes the plugin.
 *
 * Pressylo stores nothing yet. From Phase 1 on, this file removes only what can
 * be made again, unless the owner has chosen that everything goes.
 *
 * @package Pressylo
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
