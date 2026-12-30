<?php
/**
 * Sends messages to other programs.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Api;

use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Events\Events;
use Pressylo\Platform\Http\HttpClient;
use Pressylo\Platform\Http\OutsideRequestException;
use Pressylo\Platform\Jobs\JobRunner;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each message is signed. A refused one is tried eight times within a day.
 */
final class WebhookSender {

	/**
	 * Seconds until the next try.
	 */
	private const PAUSES         = array( 60, 300, 900, 3600, 10800, 25200, 43200 );
	private const MOST_FAILURES  = 20;
	private const AT_ONCE        = 10;
	private const LONGEST_ANSWER = 64 * KB_IN_BYTES;

	/**
	 * What is needed.
	 *
	 * @param WebhookRepository         $webhooks   All webhooks.
	 * @param WebhookDeliveryRepository $deliveries What waits.
	 * @param Webhooks                  $rules      Secrets and pauses.
	 * @param HttpClient                $http       Sends.
	 * @param JobRunner                 $jobs       The background.
	 */
	public function __construct(
		private readonly WebhookRepository $webhooks,
		private readonly WebhookDeliveryRepository $deliveries,
		private readonly Webhooks $rules,
		private readonly HttpClient $http,
		private readonly JobRunner $jobs,
	) {
	}

	/**
	 * Every minute: begins what is due.
	 */
	public function run_minute(): void {
		if ( $this->deliveries->find_due( 1 ) ) {
			$this->jobs->add_once( SendWebhooksJob::KEY );
		}
	}

	/**
	 * Works off what waits.
	 *
	 * @param callable(): bool $must_pause Whether the time is over.
	 * @return bool Whether nothing is left.
	 */
	public function send_waiting( callable $must_pause ): bool {
		do {
			$due = $this->deliveries->find_due( self::AT_ONCE );
			foreach ( $due as $delivery ) {
				$this->send_one( $delivery );
				if ( $must_pause() ) {
					return false;
				}
			}
		} while ( $due );
		return true;
	}

	/**
	 * Tries one message.
	 *
	 * @param array<string, mixed> $delivery The message.
	 */
	private function send_one( array $delivery ): void {
		$webhook = $this->webhooks->find( $delivery['webhook_id'], AccessScope::everything() );
		$pause   = self::PAUSES[ $delivery['attempt_count'] ] ?? 0;
		if ( ! $webhook || ! $this->deliveries->take( $delivery, time() + 2 * MINUTE_IN_SECONDS ) ) {
			return;
		}
		list( $code, $problem ) = $this->send( $webhook, $delivery['payload'] );
		$is_ok                  = '' === $problem;
		$is_last                = 0 === $pause;
		$this->deliveries->save_answer( $delivery['id'], $is_ok ? 'done' : ( $is_last ? 'failed' : 'waiting' ), $is_ok || $is_last ? null : gmdate( 'Y-m-d H:i:s', time() + $pause ), $code, $problem );
		$failures = $this->webhooks->remember_answer( $webhook['id'], $code, $is_ok, $is_last );
		if ( $is_ok || ! $is_last ) {
			return;
		}
		$is_paused = $failures >= self::MOST_FAILURES;
		if ( $is_paused ) {
			$this->rules->pause( $webhook );
		}
		Events::send(
			'webhook_failed',
			array(
				'webhook_id' => $webhook['id'],
				'name'       => $webhook['name'],
				'reason'     => $problem,
				'is_paused'  => $is_paused,
			),
			Actor::for_system()
		);
	}

	/**
	 * Sends one message now.
	 *
	 * @param array<string, mixed> $webhook The webhook.
	 * @param array<string, mixed> $message From WebhookMessage.
	 * @return array{0: int, 1: string} Code of the answer, and what went wrong.
	 */
	public function send( array $webhook, array $message ): array {
		$body = (string) wp_json_encode( $message, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		$time = time();
		$sign = array_map( static fn( string $secret ): string => 'v1=' . hash_hmac( 'sha256', "{$time}.{$body}", $secret ), $this->rules->get_secrets( $webhook ) );
		try {
			$answer = $this->http->request(
				"webhook_{$webhook['id']}",
				'POST',
				$webhook['url'],
				array(
					'Content-Type'       => 'application/json; charset=utf-8',
					'Pressylo-Event'     => $message['event'],
					'Pressylo-Delivery'  => $message['delivery_id'],
					'Pressylo-Signature' => "t={$time}," . implode( ',', $sign ),
				),
				$body,
				most_bytes: self::LONGEST_ANSWER
			);
		} catch ( OutsideRequestException $error ) {
			return array( 0, wp_specialchars_decode( $error->getMessage(), ENT_QUOTES ) );
		}
		/* translators: %d: a code such as 404. */
		return array( $answer['status'], $answer['status'] >= 200 && $answer['status'] < 300 ? '' : sprintf( __( 'The other side answered with %d.', 'pressylo' ), $answer['status'] ) );
	}
}
