<?php
/**
 * Result of a fact check.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What readers see, and what search engines get.
 */
enum Verdict: string {
	case True        = 'true';
	case MostlyTrue  = 'mostly_true';
	case HalfTrue    = 'half_true';
	case MostlyFalse = 'mostly_false';
	case False       = 'false';
	case Unproven    = 'unproven';

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return match ( $this ) {
			self::True        => __( 'True', 'pressylo' ),
			self::MostlyTrue  => __( 'Mostly true', 'pressylo' ),
			self::HalfTrue    => __( 'Half true', 'pressylo' ),
			self::MostlyFalse => __( 'Mostly false', 'pressylo' ),
			self::False       => __( 'False', 'pressylo' ),
			self::Unproven    => __( 'Not proven', 'pressylo' ),
		};
	}
}
