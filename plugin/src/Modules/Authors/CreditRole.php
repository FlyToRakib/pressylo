<?php
/**
 * What somebody did for an article.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Authors;



if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shown in the byline, e.g. "Photos: Rina Das".
 */
enum CreditRole: string {
	case Reporter     = 'reporter';
	case Photographer = 'photographer';
	case Translator   = 'translator';
	case Editor       = 'editor';

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return match ( $this ) {
			self::Reporter     => __( 'Reporter', 'pressylo' ),
			self::Photographer => __( 'Photographer', 'pressylo' ),
			self::Translator   => __( 'Translator', 'pressylo' ),
			self::Editor       => __( 'Editor', 'pressylo' ),
		};
	}
}
