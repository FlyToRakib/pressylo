<?php
/**
 * Makes issues at their time.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Newsletters;

use DateTimeImmutable;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Events\Events;
use Pressylo\Platform\Jobs\JobRunner;
use Pressylo\Platform\Jobs\WeekPlan;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Runs each minute.
 */
final class NewsletterClock {

	/**
	 * What is needed.
	 *
	 * @param NewsletterRepository      $newsletters All newsletters.
	 * @param NewsletterIssueRepository $issues      All issues.
	 * @param NewsletterIssues          $rules       Makes issues.
	 * @param JobRunner                 $runner      Starts the sending.
	 */
	public function __construct(
		private readonly NewsletterRepository $newsletters,
		private readonly NewsletterIssueRepository $issues,
		private readonly NewsletterIssues $rules,
		private readonly JobRunner $runner,
	) {
	}

	/**
	 * Begins what is due.
	 */
	public function run_minute(): void {
		foreach ( $this->newsletters->find_due() as $newsletter ) {
			$next = WeekPlan::find_next( $newsletter['schedule'], new DateTimeImmutable( 'now', wp_timezone() ) );
			if ( $this->newsletters->move_time( $newsletter['id'], $newsletter['next_issue_at'], $next ) ) {
				$this->make_issue( $newsletter );
			}
		}
		if ( $this->issues->find_due() ) {
			$this->runner->add_once( SendNewslettersJob::KEY, JobRunner::PRIORITY_BULK );
		}
	}

	/**
	 * Makes an issue. Without news there is none.
	 *
	 * @param array<string, mixed> $newsletter The newsletter.
	 */
	private function make_issue( array $newsletter ): void {
		$issue = $this->rules->create( $newsletter, '', '', null, 0 );
		if ( ! $issue['article_ids'] ) {
			$this->issues->forget( 'id', $issue['id'] );
			return;
		}
		/**
		 * Words of an issue that was made by itself.
		 *
		 * @since 1.0.0
		 *
		 * @param array<string, string> $words       "subject" and "introduction". Empty ones may be filled in.
		 * @param list<int>             $article_ids Articles of the issue.
		 */
		$words = array_filter(
			apply_filters(
				'pressylo_newsletter_words',
				array(
					'subject'      => '',
					'introduction' => '',
				),
				$issue['article_ids']
			)
		);
		if ( $words ) {
			$issue = $this->rules->update( $issue, array_intersect_key( $words, array_flip( array( 'subject', 'introduction' ) ) ), $issue['lock_version'] );
		}
		if ( $newsletter['is_automatic'] ) {
			$this->rules->plan( $issue );
			return;
		}
		Events::send(
			'newsletter_issue_waits',
			array(
				'issue_id' => $issue['id'],
				'name'     => $newsletter['name'],
				'subject'  => $issue['subject'],
			),
			Actor::for_system()
		);
	}
}
