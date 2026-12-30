<?php
/**
 * Kinds of notices.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Classifieds;

use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Their names stand in addresses, so they never change.
 */
enum ClassifiedCategory: string {

	case Jobs       = 'jobs';
	case Property   = 'property';
	case Tenders    = 'tenders';
	case Notices    = 'notices';
	case Obituaries = 'obituaries';
	case Other      = 'other';

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return match ( $this ) {
			self::Jobs       => __( 'Jobs', 'pressylo' ),
			self::Property   => __( 'Property', 'pressylo' ),
			self::Tenders    => __( 'Tenders', 'pressylo' ),
			self::Notices    => __( 'Public notices', 'pressylo' ),
			self::Obituaries => __( 'Obituaries', 'pressylo' ),
			self::Other      => __( 'Other notices', 'pressylo' ),
		};
	}

	/**
	 * Schema of a field that holds one.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_schema(): array {
		return InputFields::choice( array_column( self::cases(), 'value' ) );
	}
}
