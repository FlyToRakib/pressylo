<?php
/**
 * Repairs articles for search engines.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Modules\Seo\ArticleChecker;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Jobs\BackgroundJob;
use Pressylo\Platform\Jobs\JobProgress;
use RuntimeException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A few each day by itself, or the archive when a person has asked for it.
 */
final class RepairArticlesJob extends BackgroundJob {

	public const KEY = 'ai.repair_articles';

	/**
	 * Problems that the next article would have too.
	 */
	private const STOPS = array( 'ai_limit', 'ai_off', 'ai_not_connected', 'ai_failed', 'ai_not_possible' );

	/**
	 * What is needed.
	 *
	 * @param AutomaticWork      $work     Fills in what is empty.
	 * @param AiChangeRepository $changes  What is to be repaired.
	 * @param AiCalls            $calls    Tells what is on.
	 * @param AiSettings         $settings Decisions of the owner.
	 * @param ArchiveRepair      $archive  How many are left.
	 * @param ArticleChecker     $checker  Looks at the article again.
	 */
	public function __construct(
		private readonly AutomaticWork $work,
		private readonly AiChangeRepository $changes,
		private readonly AiCalls $calls,
		private readonly AiSettings $settings,
		private readonly ArchiveRepair $archive,
		private readonly ArticleChecker $checker,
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
		return __( 'Repair articles for search engines', 'pressylo' );
	}

	/**
	 * Works.
	 *
	 * @param array<string, mixed> $arguments "user_id" for the archive.
	 * @param JobProgress          $progress  Tells when the time is over.
	 * @throws RuntimeException When the service is busy. Then it is tried again later.
	 */
	public function run( array $arguments, JobProgress $progress ): void {
		$user_id = (int) ( $arguments['user_id'] ?? 0 );
		$count   = (int) ( $progress->get_position()['count'] ?? 0 );
		while ( $this->is_allowed( $user_id ) ) {
			$id = $this->changes->find_repairable( 1, 0 === $user_id )[0] ?? 0;
			if ( ! $id ) {
				break;
			}
			try {
				$this->work->repair( $id, $user_id );
			} catch ( ActionException $error ) {
				if ( 'ai_busy' === $error->error_code ) {
					throw new RuntimeException( esc_html( $error->getMessage() ) );
				}
				if ( in_array( $error->error_code, self::STOPS, true ) ) {
					break;
				}
				$this->changes->add_attempt( $id, AiTask::SeoRepair );
			}
			$this->checker->check( $id );
			if ( $user_id ) {
				$this->archive->set_left( $this->archive->get_left() - 1 );
			}
			++$count;
			$progress->save_portion( static fn(): array => array( array( 'count' => $count ), 1 ) );
			if ( $progress->must_pause() ) {
				return;
			}
		}
		if ( $user_id ) {
			$this->archive->set_left( 0 );
		}
		$progress->finish();
	}

	/**
	 * The service was busy every time.
	 *
	 * @param array<string, mixed> $arguments As above.
	 */
	public function give_up( array $arguments ): void {
		if ( $arguments['user_id'] ?? 0 ) {
			$this->archive->set_left( 0 );
		}
	}

	/**
	 * Whether one more article may be repaired.
	 *
	 * @param int $user_id Who has asked for the archive. 0 for the daily work.
	 */
	private function is_allowed( int $user_id ): bool {
		return $user_id ? $this->archive->get_left() > 0 : $this->calls->is_on( AiTask::SeoRepair, true ) && $this->changes->count_today() < (int) $this->settings->read( 'repairs_in_a_day' );
	}
}
