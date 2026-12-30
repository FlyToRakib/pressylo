<?php
/**
 * Adds our rows for articles from before Pressylo.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

use Pressylo\Platform\Jobs\BackgroundJob;
use Pressylo\Platform\Jobs\JobProgress;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A newspaper can bring a million of them. Until its turn comes, each works
 * with start values.
 */
final class AddArticleDetailsJob extends BackgroundJob {

	public const KEY = 'articles.add_article_details';

	private const PORTION = 50;

	/**
	 * What is needed.
	 *
	 * @param ArticleDetailsRepository $details Finds articles without a row.
	 * @param ArticleSync              $sync    Makes the rows.
	 */
	public function __construct(
		private readonly ArticleDetailsRepository $details,
		private readonly ArticleSync $sync,
	) {
	}

	/**
	 * Its name.
	 */
	public function get_key(): string {
		return self::KEY;
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Prepare older articles', 'pressylo' );
	}

	/**
	 * Goes through all old articles.
	 *
	 * @param array<string, mixed> $arguments Not needed.
	 * @param JobProgress          $progress  Position and time.
	 */
	public function run( array $arguments, JobProgress $progress ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed -- It is about all articles.
		while ( ! $progress->must_pause() ) {
			$ids = $this->details->find_without_details( (int) ( $progress->get_position()['after_id'] ?? 0 ), self::PORTION );
			if ( ! $ids ) {
				$progress->finish();
				return;
			}
			_prime_post_caches( $ids, true, true );
			$progress->save_portion(
				function () use ( $ids ): array {
					foreach ( $ids as $id ) {
						$post = get_post( $id );
						if ( $post instanceof WP_Post ) {
							$this->sync->sync( $post );
						}
					}
					return array( array( 'after_id' => max( $ids ) ), count( $ids ) );
				}
			);
		}
	}
}
