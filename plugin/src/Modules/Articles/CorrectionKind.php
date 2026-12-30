<?php
/**
 * What was wrong.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Readers see the word above the text.
 */
enum CorrectionKind: string {
	case Correction    = 'correction';
	case Clarification = 'clarification';
	case Update        = 'update';
	case Retraction    = 'retraction';

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return match ( $this ) {
			self::Correction    => __( 'Correction', 'pressylo' ),
			self::Clarification => __( 'Clarification', 'pressylo' ),
			self::Update        => __( 'Update', 'pressylo' ),
			self::Retraction    => __( 'Retraction', 'pressylo' ),
		};
	}
}
