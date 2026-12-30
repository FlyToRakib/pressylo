<?php
/**
 * Checks public articles again and again.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * First what was changed since the last time, then a part of the archive, so
 * every article comes round.
 */
final class ArticleChecker {

	private const PLACE   = 'pressylo_search_check';
	private const PORTION = 200;
	private const SECONDS = 25;

	/**
	 * What is needed.
	 *
	 * @param SearchProblemRepository $problems What was found.
	 * @param SearchChecks            $checks   The questions.
	 */
	public function __construct(
		private readonly SearchProblemRepository $problems,
		private readonly SearchChecks $checks,
	) {
	}

	/**
	 * One round. Runs every hour.
	 */
	public function run(): void {
		$ends  = time() + self::SECONDS;
		$saved = get_option( self::PLACE );
		$place = ( is_array( $saved ) ? $saved : array() ) + array(
			'moment' => gmdate( 'Y-m-d H:i:s' ),
			'after'  => 0,
			'before' => PHP_INT_MAX,
		);
		foreach ( $this->problems->find_changed( $place['moment'], $place['after'], self::PORTION ) as $row ) {
			$this->check( $row['id'] );
			$place['moment'] = $row['updated_at'];
			$place['after']  = $row['id'];
			if ( time() >= $ends ) {
				break;
			}
		}
		$rows = time() < $ends ? $this->problems->find_before( $place['before'], self::PORTION ) : array();
		foreach ( $rows as $row ) {
			$this->check( $row['id'] );
			$place['before'] = $row['id'];
			if ( time() >= $ends ) {
				break;
			}
		}
		if ( ! $rows && time() < $ends ) {
			// Through. The next round begins with the newest again.
			$place['before'] = PHP_INT_MAX;
		}
		update_option( self::PLACE, $place, false );
	}

	/**
	 * Checks one article and remembers the answer.
	 *
	 * @param int $id The article.
	 */
	public function check( int $id ): void {
		$post = get_post( $id );
		if ( $post instanceof WP_Post && 'publish' === $post->post_status ) {
			$this->problems->save( $id, array_column( $this->checks->find_problems( $post ), 'key' ) );
		}
	}
}
