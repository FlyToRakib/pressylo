<?php
/**
 * All modules of this plugin.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Core;

use Pressylo\Extension\ModuleRegistry;
use Pressylo\Platform\AccountsModule;
use Pressylo\Platform\PlatformModule;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The base comes first, and each module after those it stands on.
 */
final class OwnModules {

	/**
	 * Adds them.
	 *
	 * @param ModuleRegistry $modules List for all modules.
	 */
	public static function add( ModuleRegistry $modules ): void {
		$modules->add( new PlatformModule() );
		$modules->add( new AccountsModule() );
	}
}
