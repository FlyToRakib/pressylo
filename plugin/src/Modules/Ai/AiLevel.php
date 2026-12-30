<?php
/**
 * How much AI may do by itself.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Publishing without a person is not decided here. It belongs to the source of an import.
 */
enum AiLevel: string {
	case Off       = 'off';
	case Suggest   = 'suggest';
	case Automatic = 'automatic';
}
