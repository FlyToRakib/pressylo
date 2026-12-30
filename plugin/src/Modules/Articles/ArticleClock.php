<?php
/**
 * Does what is due.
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
 * Runs every minute.
 */
final class ArticleClock {

	private const PORTION = 50;

	/**
	 * What is needed.
	 *
	 * @param ArticleDetailsRepository $details Finds what is due.
	 * @param ArticleSync              $sync    Brings the lists up to date.
	 */
	public function __construct(
		private readonly ArticleDetailsRepository $details,
		private readonly ArticleSync $sync,
	) {
	}

	/**
	 * Publishes what WordPress has missed, and takes away what is out of date.
	 */
	public function run(): void {
		foreach ( $this->details->find_missed( self::PORTION ) as $id ) {
			// WordPress looks at the status again, so nothing is published twice.
			if ( 'future' === get_post_status( $id ) ) {
				wp_publish_post( $id );
			}
		}
		foreach ( $this->details->find_expired( self::PORTION ) as $row ) {
			$post = get_post( $row['id'] );
			if ( ! $post instanceof WP_Post ) {
				continue;
			}
			if ( ExpiryAction::Unpublish->value === $row['expiry_action'] ) {
				wp_update_post(
					array(
						'ID'          => $post->ID,
						'post_status' => 'draft',
					)
				);
			} else {
				$this->sync->sync( $post );
			}
		}
	}
}
