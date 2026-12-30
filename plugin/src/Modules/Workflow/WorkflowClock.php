<?php
/**
 * Watches deadlines and approvals.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Workflow;

use Pressylo\Modules\Articles\ArticleDetailsRepository;
use Pressylo\Modules\Articles\Articles;
use Pressylo\Modules\Articles\ArticleStage;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Data\ListQuery;
use Pressylo\Platform\Events\Events;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Remembers until when it has looked. So nothing is told twice, and nothing is
 * forgotten when the website slept for an hour.
 */
final class WorkflowClock {

	private const LAST_LOOK = 'pressylo_workflow_last_look';

	private const LEAD_SECONDS = 2 * HOUR_IN_SECONDS;

	/**
	 * What is needed.
	 *
	 * @param ArticleDetailsRepository $details   Rows of articles.
	 * @param StageChangeRepository    $changes   Since when they wait.
	 * @param Workflows                $workflows Limits of the stages.
	 */
	public function __construct(
		private readonly ArticleDetailsRepository $details,
		private readonly StageChangeRepository $changes,
		private readonly Workflows $workflows,
	) {
	}

	/**
	 * Looks at everything since the last time, at most a day back.
	 */
	public function run(): void {
		$now  = time();
		$last = max( $now - DAY_IN_SECONDS, min( $now, (int) get_option( self::LAST_LOOK, $now - MINUTE_IN_SECONDS ) ) );
		update_option( self::LAST_LOOK, $now, false );
		$this->tell_deadlines( 'deadline_approached', $last + self::LEAD_SECONDS, $now + self::LEAD_SECONDS );
		$this->tell_deadlines( 'deadline_missed', $last, $now );
		$this->tell_late_approvals( $last, $now );
	}

	/**
	 * Articles whose deadline lies in a certain time.
	 *
	 * @param string $event Name of the event.
	 * @param int    $after After this moment.
	 * @param int    $until Until this moment.
	 */
	private function tell_deadlines( string $event, int $after, int $until ): void {
		$rows = $this->details->list(
			AccessScope::everything(),
			new ListQuery(
				array(
					'due_from'    => gmdate( 'Y-m-d H:i:s', $after + 1 ),
					'due_until'   => gmdate( 'Y-m-d H:i:s', $until ),
					'stage'       => array_column( array( ArticleStage::Writing, ArticleStage::Returned, ArticleStage::SectionEdit, ArticleStage::CopyEdit, ArticleStage::FactCheck, ArticleStage::LegalReview ), 'value' ),
					'is_in_trash' => false,
				),
				'due',
				false,
				100
			)
		)->rows;
		foreach ( $rows as $row ) {
			Events::send(
				$event,
				array(
					'article_id' => $row['id'],
					'due_at'     => $row['due_at'],
				),
				Actor::for_system()
			);
		}
	}

	/**
	 * Articles that reached the limit of their stage in a certain time.
	 *
	 * @param int $after After this moment.
	 * @param int $until Until this moment.
	 */
	private function tell_late_approvals( int $after, int $until ): void {
		$limits = array();
		foreach ( $this->workflows->get_all() as $workflow ) {
			foreach ( $workflow->stages as $stage ) {
				if ( $stage->time_limit_hours ) {
					$limits[ $stage->stage->value ][ $stage->time_limit_hours ] = true;
				}
			}
		}
		foreach ( $limits as $key => $hours_of_stage ) {
			foreach ( array_keys( $hours_of_stage ) as $hours ) {
				$wait = $hours * HOUR_IN_SECONDS;
				$ids  = $this->changes->find_waiting( ArticleStage::from( $key ), gmdate( 'Y-m-d H:i:s', $after - $wait ), gmdate( 'Y-m-d H:i:s', $until - $wait ) );
				$rows = $this->details->find_many( $ids, AccessScope::everything() );
				foreach ( $rows as $row ) {
					$this->tell_when_late( $row, $hours );
				}
			}
		}
	}

	/**
	 * Tells about one article, when its own workflow has this limit.
	 *
	 * @param array<string, mixed> $row   The article.
	 * @param int                  $hours The limit.
	 */
	private function tell_when_late( array $row, int $hours ): void {
		foreach ( $this->workflows->find_for_section( $row['main_section_id'] )->stages as $stage ) {
			if ( $stage->stage->value === $row['stage'] && $stage->time_limit_hours === $hours ) {
				Events::send(
					'approval_waited_too_long',
					array(
						'article_id'  => $row['id'],
						'stage'       => $row['stage'],
						'waits_since' => $this->changes->get_moments( array( $row['id'] ) )[ $row['id'] ] ?? '',
					),
					Actor::for_system()
				);
			}
		}
	}
}
