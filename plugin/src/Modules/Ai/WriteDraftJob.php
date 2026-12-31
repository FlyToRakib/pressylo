<?php
/**
 * Writes articles that people have asked AI for.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Events\Events;
use Pressylo\Platform\Jobs\BackgroundJob;
use Pressylo\Platform\Jobs\JobProgress;
use RuntimeException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One step after the other. The person can go on with something else.
 */
final class WriteDraftJob extends BackgroundJob {

	public const KEY = 'ai.write_draft';

	/**
	 * What is needed.
	 *
	 * @param AiDraftRepository $drafts What is to be written.
	 * @param DraftWriter       $writer Writes.
	 */
	public function __construct(
		private readonly AiDraftRepository $drafts,
		private readonly DraftWriter $writer,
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
		return __( 'Write articles with AI', 'pressylo' );
	}

	/**
	 * Works.
	 *
	 * @param array<string, mixed> $arguments "draft_id".
	 * @param JobProgress          $progress  Tells when the time is over.
	 * @throws RuntimeException When the service is busy. Then it is tried again later.
	 */
	public function run( array $arguments, JobProgress $progress ): void {
		$is_more = true;
		while ( $is_more ) {
			$draft = $this->drafts->find( $arguments['draft_id'], AccessScope::everything() );
			if ( ! $draft || 'working' !== $draft['status'] ) {
				break;
			}
			try {
				$is_more = $this->writer->do_step( $draft );
			} catch ( ActionException $error ) {
				if ( 'ai_busy' === $error->error_code ) {
					throw new RuntimeException( esc_html( $error->getMessage() ) );
				}
				$this->stop( $draft, $error->getMessage() );
				break;
			}
			// Tells that this process is still alive.
			$progress->save_portion( static fn(): array => array( array( 'step' => $draft['step'] ), 1 ) );
			if ( $is_more && $progress->must_pause() ) {
				return;
			}
			if ( ! $is_more ) {
				$this->announce( $draft );
			}
		}
		$progress->finish();
	}

	/**
	 * The service was busy every time.
	 *
	 * @param array<string, mixed> $arguments "draft_id".
	 */
	public function give_up( array $arguments ): void {
		$draft = $this->drafts->find( $arguments['draft_id'], AccessScope::everything() );
		if ( $draft && 'working' === $draft['status'] ) {
			$this->stop( $draft, __( 'The AI service does not answer. The finished steps are saved.', 'pressylo' ) );
		}
	}

	/**
	 * Keeps the finished steps and tells the person.
	 *
	 * @param array<string, mixed> $draft   The draft.
	 * @param string               $problem Why.
	 */
	private function stop( array $draft, string $problem ): void {
		$this->drafts->update(
			$draft['id'],
			array(
				'status'  => 'failed',
				'problem' => mb_substr( $problem, 0, 400 ),
			),
			$draft['lock_version']
		);
		$this->announce( $draft, true );
	}

	/**
	 * Tells that it is over.
	 *
	 * @param array<string, mixed> $draft      The draft.
	 * @param bool                 $has_failed Whether it had to stop.
	 */
	private function announce( array $draft, bool $has_failed = false ): void {
		$input = $this->drafts->find( $draft['id'], AccessScope::everything() )['input'] ?? $draft['input'];
		Events::send(
			'ai_draft_finished',
			array(
				'article_id'      => $draft['article_id'],
				'user_id'         => $draft['created_by'],
				'has_failed'      => $has_failed,
				'is_quiet'        => ! empty( $input['is_quiet'] ),
				// The version that AI has left. 0 when a person has worked on it in between.
				'article_version' => $input['article_version'] ?? 0,
			),
			Actor::for_system()
		);
	}
}
