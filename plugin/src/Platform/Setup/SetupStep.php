<?php
/**
 * The steps of the setup.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Setup;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * In the order in which they are asked. "Ready" has no step of its own: it is
 * the action that finishes the setup.
 */
enum SetupStep: string {
	case Publication = 'publication';
	case Kind        = 'kind';
	case Sections    = 'sections';
	case Team        = 'team';
	case Look        = 'look';
	case Ai          = 'ai';
	case Search      = 'search';
	case Speed       = 'speed';

	/**
	 * Module without which there is nothing to ask. Empty for none.
	 */
	public function get_module(): string {
		return match ( $this ) {
			self::Ai     => 'ai',
			self::Search => 'seo',
			default      => '',
		};
	}
}
