<?php
/**
 * What an action does to data.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Actions;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Also tells AI apps how careful they must be.
 */
enum ActionEffect: string {
	case Read        = 'read';
	case Write       = 'write';
	case Destructive = 'destructive';
}
