<?php
/**
 * State of a post.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\SocialPublishing;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A post that nobody can be sure about has failed. A person looks first.
 */
enum SocialPostStatus: string {

	case Waiting  = 'waiting';
	case Sending  = 'sending';
	case Sent     = 'sent';
	case Failed   = 'failed';
	case Canceled = 'canceled';
	case Removed  = 'removed';

	/**
	 * Whether the same article may be planned again for this account.
	 */
	public function is_free(): bool {
		return ! in_array( $this, array( self::Sending, self::Sent ), true );
	}
}
