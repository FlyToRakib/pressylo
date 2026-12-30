<?php
/**
 * Kinds of stories.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * It decides which fields, which layout and which data for search engines fit.
 */
enum StoryFormat: string {
	case Standard     = 'standard';
	case Breaking     = 'breaking';
	case LiveBlog     = 'live_blog';
	case Video        = 'video';
	case Audio        = 'audio';
	case Gallery      = 'gallery';
	case Opinion      = 'opinion';
	case Editorial    = 'editorial';
	case Analysis     = 'analysis';
	case Interview    = 'interview';
	case Review       = 'review';
	case Explainer    = 'explainer';
	case FactCheck    = 'fact_check';
	case PressRelease = 'press_release';
	case Sponsored    = 'sponsored';

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return match ( $this ) {
			self::Standard     => __( 'Standard', 'pressylo' ),
			self::Breaking     => __( 'Breaking news', 'pressylo' ),
			self::LiveBlog     => __( 'Live blog', 'pressylo' ),
			self::Video        => __( 'Video', 'pressylo' ),
			self::Audio        => __( 'Audio', 'pressylo' ),
			self::Gallery      => __( 'Photo gallery', 'pressylo' ),
			self::Opinion      => __( 'Opinion', 'pressylo' ),
			self::Editorial    => __( 'Editorial', 'pressylo' ),
			self::Analysis     => __( 'Analysis', 'pressylo' ),
			self::Interview    => __( 'Interview', 'pressylo' ),
			self::Review       => __( 'Review', 'pressylo' ),
			self::Explainer    => __( 'Explainer', 'pressylo' ),
			self::FactCheck    => __( 'Fact-check', 'pressylo' ),
			self::PressRelease => __( 'Press release', 'pressylo' ),
			self::Sponsored    => __( 'Sponsored', 'pressylo' ),
		};
	}
}
