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
	 * Formats that add-ons have added. For readers and search engines they are
	 * like a standard article with another word above the headline.
	 *
	 * @return array<string, string> Name by key.
	 */
	public static function get_own(): array {
		/**
		 * More kinds of stories.
		 *
		 * @since 1.0.0
		 *
		 * @param array<string, string> $formats Name by key. A key has at most 20 small letters, digits and "_".
		 */
		$formats = apply_filters( 'pressylo_story_formats', array() );
		return array_filter( is_array( $formats ) ? $formats : array(), static fn( mixed $name, mixed $key ): bool => is_string( $name ) && 1 === preg_match( '/^[a-z][a-z0-9_]{0,19}$/', (string) $key ) && ! self::tryFrom( (string) $key ), ARRAY_FILTER_USE_BOTH );
	}

	/**
	 * All keys that can be chosen.
	 *
	 * @return list<string>
	 */
	public static function list_keys(): array {
		return array( ...array_column( self::cases(), 'value' ), ...array_keys( self::get_own() ) );
	}

	/**
	 * Name of any format, also of an add-on.
	 *
	 * @param string $key Its key.
	 */
	public static function name( string $key ): string {
		return self::tryFrom( $key )?->get_label() ?? self::get_own()[ $key ] ?? '';
	}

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
