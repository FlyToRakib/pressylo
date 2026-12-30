<?php
/**
 * A card that cannot be drawn.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Photocards;

use RuntimeException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Its message is for people.
 */
final class CardException extends RuntimeException {

	/**
	 * A problem.
	 *
	 * @param string $problem "headline_too_long", "letters_missing", "quote_missing", "number_missing" or "no_library".
	 */
	public function __construct( public readonly string $problem ) { // phpcs:ignore Generic.CodeAnalysis.UselessOverridingMethod.Found -- It keeps the name of the problem.
		parent::__construct( $problem );
	}

	/**
	 * What a person reads.
	 *
	 * @param string $problem The problem.
	 */
	public static function describe( string $problem ): string {
		return match ( $problem ) {
			'headline_too_long' => __( 'The headline is too long for this card. Write a shorter one.', 'pressylo' ),
			'letters_missing'   => __( 'Our fonts do not know all letters of this text.', 'pressylo' ),
			'quote_missing'     => __( 'Write what was said, and who said it.', 'pressylo' ),
			'number_missing'    => __( 'Write the number and what it means.', 'pressylo' ),
			'articles_missing'  => __( 'None of these articles is public any more.', 'pressylo' ),
			'no_library'        => __( 'This server has no library for pictures (GD). Please ask your host for it.', 'pressylo' ),
			default             => '',
		};
	}
}
