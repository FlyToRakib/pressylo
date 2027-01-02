<?php
/**
 * Sends issues to all who want them.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Newsletters;

use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Events\Events;
use Pressylo\Platform\Limits\RateLimiter;
use Pressylo\Platform\Mail\EmailSettings;
use Pressylo\Platform\Mail\EmailStatus;
use Pressylo\Platform\Mail\Mailer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Twenty emails at a time. The place in the list is saved before each group,
 * so after a stop it goes on, and nobody gets an issue twice.
 */
final class NewsletterSender {

	private const GROUP         = 20;
	private const GROUP_SECONDS = 5 * MINUTE_IN_SECONDS;
	private const MOST_RETRIES  = 6;
	private const RETRY_AFTER   = 10 * MINUTE_IN_SECONDS;

	/**
	 * What is needed.
	 *
	 * @param NewsletterIssueRepository $issues   All issues.
	 * @param NewsletterIssues          $rules    Their rules.
	 * @param SubscriberRepository      $people   Who gets them.
	 * @param SubscriberLinks           $links    Links for leaving.
	 * @param Mailer                    $mailer   Sends.
	 * @param EmailSettings             $settings How many are allowed in a minute.
	 * @param RateLimiter               $limiter  Counts.
	 */
	public function __construct(
		private readonly NewsletterIssueRepository $issues,
		private readonly NewsletterIssues $rules,
		private readonly SubscriberRepository $people,
		private readonly SubscriberLinks $links,
		private readonly Mailer $mailer,
		private readonly EmailSettings $settings,
		private readonly RateLimiter $limiter,
	) {
	}

	/**
	 * Sends what is due.
	 *
	 * @param callable(): bool $must_pause Says when the time is over.
	 * @return bool Whether nothing is left for now.
	 */
	public function send_due( callable $must_pause ): bool {
		foreach ( $this->issues->find_due() as $issue ) {
			if ( NewsletterIssueRepository::SCHEDULED === $issue['status'] ) {
				$issue = $this->start( $issue );
			}
			while ( $issue ) {
				if ( $must_pause() ) {
					return false;
				}
				if ( ! $this->may_send_now() ) {
					// The next minute goes on.
					return true;
				}
				$issue = $this->send_group( $issue );
			}
		}
		return true;
	}

	/**
	 * Makes the email and begins.
	 *
	 * @param array<string, mixed> $issue The issue.
	 * @return array<string, mixed>|null Null when it cannot begin.
	 */
	private function start( array $issue ): ?array {
		$email      = $this->rules->read_email( $issue );
		$is_empty   = ! $email['article_ids'] && '' === trim( $issue['introduction'] );
		$is_started = $this->issues->move_state(
			$issue['id'],
			NewsletterIssueRepository::SCHEDULED,
			$is_empty ? array(
				'status'  => NewsletterIssueRepository::DRAFT,
				'problem' => __( 'All articles of this issue were taken off the website, so it was not sent.', 'pressylo' ),
			) : array(
				'status'      => NewsletterIssueRepository::SENDING,
				'html'        => $email['html'],
				'plain_text'  => $email['plain_text'],
				'article_ids' => (string) wp_json_encode( $email['article_ids'] ),
				'ad_id'       => $email['ad_id'],
				'started_at'  => gmdate( 'Y-m-d H:i:s' ),
				'total_count' => $this->people->count_by_newsletter()[ $issue['newsletter_id'] ] ?? 0,
			)
		);
		return $is_started && ! $is_empty ? $this->rules->find( $issue['id'] ) : null;
	}

	/**
	 * Half of what the server may send in a minute stays free for other emails.
	 */
	private function may_send_now(): bool {
		$limit = $this->settings->get_minute_limit();
		return $limit <= 0 || 0 === $this->limiter->count( 'newsletter_groups', max( 1, intdiv( $limit, 2 * $this->get_group_size() ) ), MINUTE_IN_SECONDS );
	}

	/**
	 * How many emails go out together.
	 */
	private function get_group_size(): int {
		$limit = $this->settings->get_minute_limit();
		return $limit > 0 ? max( 1, min( self::GROUP, intdiv( $limit, 2 ) ) ) : self::GROUP;
	}

	/**
	 * Sends to the next people.
	 *
	 * @param array<string, mixed> $issue The issue.
	 * @return array<string, mixed>|null The issue again when there is more to do now.
	 */
	private function send_group( array $issue ): ?array {
		$is_retry = $issue['retry_count'] > 0;
		$group    = $this->people->find_group( $issue['newsletter_id'], $issue['last_subscriber_id'], $this->get_group_size(), $is_retry ? $issue['id'] : 0 );
		if ( ! $group ) {
			$this->finish_round( $issue );
			return null;
		}
		$ids  = array_column( $group, 'id' );
		$last = (int) end( $ids );
		if ( ! $this->issues->take_group( $issue['id'], $issue['last_subscriber_id'], $last, self::GROUP_SECONDS ) ) {
			// Somebody stopped it, or another process has it.
			return null;
		}
		if ( $is_retry ) {
			$this->people->set_waiting( $issue['newsletter_id'], $ids, 0 );
		}
		$results = $this->mailer->send_newsletter( array_map( fn( array $person ): array => $this->address( $issue, $person ), $group ), $issue['subject'] );
		$waiting = array();
		$sent    = 0;
		$failed  = 0;
		foreach ( $results as $place => $result ) {
			if ( EmailStatus::Queued === $result ) {
				$waiting[] = $ids[ $place ];
			} elseif ( EmailStatus::Sent === $result ) {
				++$sent;
			} else {
				++$failed;
				if ( in_array( $result, array( EmailStatus::Bounced, EmailStatus::Suppressed ), true ) ) {
					$this->people->set_status( $ids[ $place ], SubscriberRepository::STOPPED );
				}
			}
		}
		$this->people->set_waiting( $issue['newsletter_id'], $waiting, $issue['id'] );
		$this->issues->add( $issue['id'], 'sent_count', $sent );
		$this->issues->add( $issue['id'], 'failed_count', $failed );
		if ( count( $waiting ) === count( $group ) ) {
			// The service takes nothing now. The others wait where they are.
			$this->issues->move_state( $issue['id'], NewsletterIssueRepository::SENDING, array( 'retry_at' => gmdate( 'Y-m-d H:i:s', time() + self::RETRY_AFTER ) ) );
			return null;
		}
		$this->issues->move_state( $issue['id'], NewsletterIssueRepository::SENDING, array( 'retry_at' => null ) );
		return array( 'last_subscriber_id' => $last ) + $issue;
	}

	/**
	 * The end of the list: those who wait get another chance, else it is done.
	 *
	 * @param array<string, mixed> $issue The issue.
	 */
	private function finish_round( array $issue ): void {
		$waits = array() !== $this->people->find_group( $issue['newsletter_id'], 0, 1, $issue['id'] );
		if ( $waits && $issue['retry_count'] < self::MOST_RETRIES ) {
			$this->issues->move_state(
				$issue['id'],
				NewsletterIssueRepository::SENDING,
				array(
					'retry_count'        => $issue['retry_count'] + 1,
					'retry_at'           => gmdate( 'Y-m-d H:i:s', time() + self::RETRY_AFTER ),
					'last_subscriber_id' => 0,
				)
			);
			return;
		}
		$is_done = $this->issues->move_state(
			$issue['id'],
			NewsletterIssueRepository::SENDING,
			array(
				'status'      => NewsletterIssueRepository::SENT,
				'retry_at'    => null,
				'finished_at' => gmdate( 'Y-m-d H:i:s' ),
			)
		);
		if ( ! $is_done ) {
			return;
		}
		$fresh = $this->rules->find( $issue['id'] );
		Events::send(
			'newsletter_sent',
			array(
				'issue_id'      => $fresh['id'],
				'newsletter_id' => $fresh['newsletter_id'],
				'subject'       => $fresh['subject'],
				'sent_count'    => $fresh['sent_count'],
				'failed_count'  => max( 0, $fresh['total_count'] - $fresh['sent_count'] ),
				'ad_id'         => $fresh['ad_id'],
				'user_id'       => $fresh['created_by'],
			),
			Actor::for_system()
		);
	}

	/**
	 * The email for one person.
	 *
	 * @param array<string, mixed>          $issue  The issue.
	 * @param array{id: int, email: string} $person Who.
	 * @return array{address: string, html: string, text: string, headers: array<string, string>}
	 */
	private function address( array $issue, array $person ): array {
		$token = $this->links->create_leave( $person['id'], $issue['newsletter_id'] );
		$url   = $this->links->get_leave_url( $token );
		return array(
			'address' => $person['email'],
			'html'    => str_replace( NewsletterWriter::LEAVE_MARK, esc_url( $url ), $issue['html'] ),
			'text'    => str_replace( NewsletterWriter::LEAVE_MARK, $url, $issue['plain_text'] ),
			'headers' => array(
				'List-Unsubscribe'      => '<' . NewsletterRoutes::get_leave_url( $token ) . '>',
				'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
			),
		);
	}

	/**
	 * Sends an issue to one colleague only.
	 *
	 * @param array<string, mixed> $issue The issue.
	 * @param string               $email Where to.
	 */
	public function send_test( array $issue, string $email ): EmailStatus {
		$content = $this->rules->read_email( $issue );
		$results = $this->mailer->send_newsletter(
			array(
				$this->address(
					array(
						'html'       => $content['html'],
						'plain_text' => $content['plain_text'],
					) + $issue,
					array(
						'id'    => 0,
						'email' => $email,
					)
				),
			),
			/* translators: %s: subject of an email. */
			sprintf( __( 'Test: %s', 'pressylo' ), $issue['subject'] )
		);
		return $results[0] ?? EmailStatus::Failed;
	}
}
