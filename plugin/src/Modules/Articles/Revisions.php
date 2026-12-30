<?php
/**
 * Reads versions of articles.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Actions\ActionException;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * They lie in WordPress. An unsaved text belongs to one person.
 */
final class Revisions {

	/**
	 * A version of an article.
	 *
	 * @param WP_Post $post       The article.
	 * @param int     $version_id The version. 0 for how it is now.
	 * @param Actor   $actor      Who is asking.
	 * @throws ActionException When it does not belong to the article.
	 */
	public static function find( WP_Post $post, int $version_id, Actor $actor ): WP_Post {
		if ( 0 === $version_id ) {
			return $post;
		}
		$version    = wp_get_post_revision( $version_id );
		$is_foreign = $version instanceof WP_Post && wp_is_post_autosave( $version ) && (int) $version->post_author !== $actor->user_id;
		if ( ! $version instanceof WP_Post || $version->post_parent !== $post->ID || $is_foreign ) {
			throw ActionException::not_found();
		}
		return $version;
	}
}
