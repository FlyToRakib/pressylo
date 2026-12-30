<?php
/**
 * Which files somebody may change.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\MediaLibrary;

use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Policy;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The own ones, and all with the right for the library.
 */
final class MediaScope {

	/**
	 * What is needed.
	 *
	 * @param Policy $policy Decides.
	 */
	public function __construct( private readonly Policy $policy ) {
	}

	/**
	 * What the person may change.
	 *
	 * @param Actor $actor Who is asking.
	 */
	public function get( Actor $actor ): AccessScope {
		return $this->policy->can( $actor, 'manage_media' ) ? AccessScope::everything() : AccessScope::limited_to( array( 'own' => array( $actor->user_id ) ) );
	}
}
