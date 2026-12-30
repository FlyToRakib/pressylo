<?php
/**
 * Prepares an article that waits for approval.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Jobs\BackgroundJob;
use Pressylo\Platform\Jobs\JobProgress;
use Pressylo\Platform\Jobs\JobRunner;
use RuntimeException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * It waits while a person has the article open.
 */
final class PrepareArticleJob extends BackgroundJob {

	public const KEY = 'ai.prepare_article';

	private const MOST_TRIES = 12;
	private const WAITS      = 5 * MINUTE_IN_SECONDS;

	/**
	 * What is needed.
	 *
	 * @param AutomaticWork $work Fills in what is empty.
	 * @param JobRunner     $jobs Tries it again later.
	 */
	public function __construct(
		private readonly AutomaticWork $work,
		private readonly JobRunner $jobs,
	) {
	}

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return self::KEY;
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Prepare articles with AI', 'pressylo' );
	}

	/**
	 * Works.
	 *
	 * @param array<string, mixed> $arguments "article_id" and "tries".
	 * @param JobProgress          $progress  Tells when the time is over.
	 * @throws RuntimeException When the service is busy. Then it is tried again later.
	 */
	public function run( array $arguments, JobProgress $progress ): void {
		$id = $arguments['article_id'];
		require_once ABSPATH . 'wp-admin/includes/post.php';
		if ( wp_check_post_lock( $id ) && $arguments['tries'] < self::MOST_TRIES ) {
			// Nobody likes it when a text changes under their hands.
			$this->jobs->add(
				self::KEY,
				array(
					'article_id' => $id,
					'tries'      => $arguments['tries'] + 1,
				),
				run_after: time() + self::WAITS
			);
		} else {
			try {
				$this->work->prepare( $id );
			} catch ( ActionException $error ) {
				if ( 'ai_busy' === $error->error_code ) {
					throw new RuntimeException( esc_html( $error->getMessage() ) );
				}
				// The article simply stays as it is.
			}
		}
		$progress->finish();
	}

}
