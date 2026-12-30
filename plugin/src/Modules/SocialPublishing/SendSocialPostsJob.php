<?php
/**
 * Job: posts whose time has come.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\SocialPublishing;

use Pressylo\Platform\Jobs\BackgroundJob;
use Pressylo\Platform\Jobs\JobProgress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Goes on until nothing is due or the time is over.
 */
final class SendSocialPostsJob extends BackgroundJob {

	public const KEY = 'social_publishing.send_social_posts';

	/**
	 * What is needed.
	 *
	 * @param SocialPosts $posts Sends.
	 */
	public function __construct( private readonly SocialPosts $posts ) {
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
		return __( 'Send posts to social networks', 'pressylo' );
	}

	/**
	 * Sends.
	 *
	 * @param array<string, mixed> $arguments Not used.
	 * @param JobProgress          $progress  Tells when the time is over.
	 */
	public function run( array $arguments, JobProgress $progress ): void {
		if ( $this->posts->send_due( $progress->must_pause( ... ) ) ) {
			$progress->finish();
		}
	}
}
