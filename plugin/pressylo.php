<?php
/**
 * Plugin Name:       Pressylo
 * Plugin URI:        https://github.com/FlyToRakib/pressylo
 * Description:       A complete newsroom inside WordPress: articles, editorial workflow, advertising, search, AI and automation for online newspapers.
 * Version:           0.1.0
 * Requires at least: 7.0
 * Tested up to:      7.2
 * Requires PHP:      8.3
 * Author:            Degird
 * Author URI:        https://degird.com/
 * License:           GPL-3.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain:       pressylo
 * Domain Path:       /languages
 *
 * @package Pressylo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PRESSYLO_VERSION', '0.1.0' );
define( 'PRESSYLO_FILE', __FILE__ );
// Raised only when a change would break an add-on.
define( 'PRESSYLO_EXTENSION_API', 1 );

require_once __DIR__ . '/src/Core/Requirements.php';

if ( ! \Pressylo\Core\Requirements::are_met() ) {
	add_action( 'admin_notices', array( \Pressylo\Core\Requirements::class, 'render_notice' ) );
	return;
}

require_once __DIR__ . '/vendor/autoload.php';

\Pressylo\Core\Plugin::start();
