<?php
/**
 * Things on a checklist that Pressylo knows.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Workflow;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Some are found out without anybody. The others, and those that a newsroom
 * writes itself, are ticked by a person.
 */
enum ChecklistRule: string {
	case MainImage    = 'main_image';
	case ImageCredit  = 'image_credit';
	case AltText      = 'alt_text';
	case Standfirst   = 'standfirst';
	case Topic        = 'topic';
	case TwoSources   = 'two_sources';
	case NamesChecked = 'names_checked';

	/**
	 * What must be done.
	 */
	public function get_label(): string {
		return match ( $this ) {
			self::MainImage    => __( 'It has a main picture', 'pressylo' ),
			self::ImageCredit  => __( 'The main picture has a credit', 'pressylo' ),
			self::AltText      => __( 'The main picture is described for blind people', 'pressylo' ),
			self::Standfirst   => __( 'It has an introduction', 'pressylo' ),
			self::Topic        => __( 'It has a topic', 'pressylo' ),
			self::TwoSources   => __( 'Two sources confirm it', 'pressylo' ),
			self::NamesChecked => __( 'Names and numbers are checked', 'pressylo' ),
		};
	}

	/**
	 * Whether nobody has to tick it.
	 */
	public function is_automatic(): bool {
		return ! in_array( $this, array( self::TwoSources, self::NamesChecked ), true );
	}

	/**
	 * Whether it only counts for an article with a main picture.
	 */
	public function is_about_picture(): bool {
		return in_array( $this, array( self::ImageCredit, self::AltText ), true );
	}
}
