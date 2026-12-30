<?php
/**
 * Decides what readers may see.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The only place that knows. Lists, feeds, search, push, social networks and AI
 * all ask here.
 */
final class ArticleVisibility {

	/**
	 * Whether everybody may read the article at its address.
	 *
	 * @param WP_Post              $post A post.
	 * @param array<string, mixed> $row  Its row.
	 */
	public static function is_public( WP_Post $post, array $row ): bool {
		return 'publish' === $post->post_status && ! self::is_under_embargo( $row );
	}

	/**
	 * Whether it appears in lists, feeds and the search. Not when it was
	 * retracted, is out of date or needs a password.
	 *
	 * @param WP_Post              $post A post.
	 * @param array<string, mixed> $row  Its row.
	 */
	public static function is_listed( WP_Post $post, array $row ): bool {
		return self::is_public( $post, $row ) && '' === $post->post_password && null === $row['retracted_at'] && ( null === $row['expires_at'] || $row['expires_at'] > gmdate( 'Y-m-d H:i:s' ) );
	}

	/**
	 * Whether nobody outside may know it yet.
	 *
	 * @param array<string, mixed> $row   A row.
	 * @param string               $until A time in the future at which it would be published. Empty for now.
	 */
	public static function is_under_embargo( array $row, string $until = '' ): bool {
		return null !== $row['embargo_until'] && $row['embargo_until'] > ( '' === $until ? gmdate( 'Y-m-d H:i:s' ) : $until );
	}
}
