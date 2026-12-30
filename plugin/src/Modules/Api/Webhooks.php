<?php
/**
 * Rules of webhooks.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Api;

use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Crypto\Encryptor;
use Pressylo\Platform\Data\Moment;
use Pressylo\Platform\Events\Events;
use Pressylo\Platform\Jobs\JobRunner;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Which address wants to know what, and what it gets.
 */
final class Webhooks {

	public const MOST   = 50;
	public const STATES = array( 'active', 'paused' );

	private const EVENTS_OPTION = 'pressylo_webhook_events';
	private const PREFIX        = 'whsec_';
	private const PURPOSE       = 'webhook_secret';

	/**
	 * What is needed.
	 *
	 * @param WebhookRepository         $webhooks   All webhooks.
	 * @param WebhookDeliveryRepository $deliveries What was sent.
	 * @param WebhookMessage            $message    What is said.
	 * @param ExtensionRegistries       $registries Events.
	 * @param Encryptor                 $encryptor  Keeps secrets.
	 * @param JobRunner                 $jobs       The background.
	 */
	public function __construct(
		private readonly WebhookRepository $webhooks,
		private readonly WebhookDeliveryRepository $deliveries,
		private readonly WebhookMessage $message,
		private readonly ExtensionRegistries $registries,
		private readonly Encryptor $encryptor,
		private readonly JobRunner $jobs,
	) {
	}

	/**
	 * What a person fills in.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_input_fields(): array {
		return array(
			'name'   => InputFields::text( 120, 1 ),
			'url'    => InputFields::text( 500, 1 ),
			'events' => array(
				'type'     => 'array',
				'minItems' => 1,
				'maxItems' => 100,
				'items'    => InputFields::text( 60, 1 ),
			),
			'status' => InputFields::choice( self::STATES ),
		);
	}

	/**
	 * Schema of describe().
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		$number = array( 'type' => 'integer' );
		return array(
			'id'      => $number,
			'version' => $number,
		) + self::get_input_fields() + array(
			'failure_count' => $number,
			'last_code'     => $number,
			'last_sent_at'  => array( 'type' => 'string' ),
		);
	}

	/**
	 * One webhook.
	 *
	 * @param int $id Its id.
	 * @return array<string, mixed>
	 * @throws ActionException When it does not exist.
	 */
	public function find( int $id ): array {
		return $this->webhooks->find( $id, AccessScope::everything() ) ?? throw ActionException::not_found();
	}

	/**
	 * Saves a webhook.
	 *
	 * @param array<string, mixed>|null $old     What it was. Null for a new one.
	 * @param array<string, mixed>      $input   Fields of get_input_fields().
	 * @param int                       $version Version that was read.
	 * @param int                       $user_id Who saves it.
	 * @return array{0: array<string, mixed>, 1: string} The row, and the secret of a new one.
	 * @throws ActionException When something is wrong.
	 */
	public function save( ?array $old, array $input, int $version, int $user_id ): array {
		$errors  = array();
		$changes = array_intersect_key( $input, self::get_input_fields() );
		if ( isset( $changes['name'] ) ) {
			$changes['name'] = sanitize_text_field( $changes['name'] );
		}
		if ( isset( $changes['url'] ) ) {
			$changes['url'] = sanitize_url( $changes['url'], array( 'https' ) );
			$parts          = wp_parse_url( $changes['url'] );
			if ( empty( $parts['host'] ) || isset( $parts['user'] ) || isset( $parts['pass'] ) || 443 !== ( $parts['port'] ?? 443 ) ) {
				$errors['url'] = esc_html__( 'Please enter a complete address with https://.', 'pressylo' );
			}
		}
		if ( isset( $changes['events'] ) ) {
			$changes['events'] = array_values( array_unique( $changes['events'] ) );
			if ( array_diff( $changes['events'], array_keys( $this->registries->public_events->get_all() ) ) ) {
				$errors['events'] = esc_html__( 'Please choose what must happen.', 'pressylo' );
			}
		}
		if ( ! $old && count( $this->webhooks->find_all() ) >= self::MOST ) {
			/* translators: %d: a number. */
			$errors['name'] = esc_html( sprintf( __( 'There can be %d webhooks at most.', 'pressylo' ), self::MOST ) );
		}
		if ( $errors ) {
			throw ActionException::invalid_input( $errors ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Escaped above, one by one.
		}
		if ( 'active' === ( $changes['status'] ?? '' ) ) {
			$changes['failure_count'] = 0;
		}
		$secret = '';
		if ( $old ) {
			$this->webhooks->update( $old['id'], $changes, $version );
			$id = $old['id'];
		} else {
			$secret = self::create_secret();
			$id     = $this->webhooks->insert( $changes + array( 'status' => 'active' ) + array( 'secret_encrypted' => $this->encryptor->encrypt( $secret, self::PURPOSE ) ), $user_id );
		}
		$this->remember_events();
		return array( $this->find( $id ), $secret );
	}

	/**
	 * Gives a webhook a new secret. The old one is valid for one more day.
	 *
	 * @param array<string, mixed> $row The webhook.
	 * @return string The new secret.
	 */
	public function renew_secret( array $row ): string {
		$secret = self::create_secret();
		$this->webhooks->update(
			$row['id'],
			array(
				'secret_encrypted'     => $this->encryptor->encrypt( $secret, self::PURPOSE ),
				'old_secret_encrypted' => $row['secret_encrypted'],
				'old_secret_until'     => gmdate( 'Y-m-d H:i:s', time() + DAY_IN_SECONDS ),
			),
			$row['lock_version']
		);
		return $secret;
	}

	/**
	 * Secrets that are valid now, the newest first.
	 *
	 * @param array<string, mixed> $row The webhook.
	 * @return list<string>
	 */
	public function get_secrets( array $row ): array {
		$secrets = array( $this->encryptor->decrypt( $row['secret_encrypted'], self::PURPOSE ) );
		if ( '' !== $row['old_secret_encrypted'] && $row['old_secret_until'] > gmdate( 'Y-m-d H:i:s' ) ) {
			$secrets[] = $this->encryptor->decrypt( $row['old_secret_encrypted'], self::PURPOSE );
		}
		return $secrets;
	}

	/**
	 * A new secret.
	 */
	private static function create_secret(): string {
		return self::PREFIX . bin2hex( random_bytes( 32 ) );
	}

	/**
	 * Switches one off after too many messages were refused.
	 *
	 * @param array<string, mixed> $row The webhook.
	 */
	public function pause( array $row ): void {
		$fresh = $this->find( $row['id'] );
		if ( 'active' === $fresh['status'] ) {
			$this->webhooks->update( $fresh['id'], array( 'status' => 'paused' ), $fresh['lock_version'] );
			$this->remember_events();
		}
	}

	/**
	 * Deletes one.
	 *
	 * @param int $id Its id.
	 */
	public function delete( int $id ): void {
		$this->webhooks->delete( $id );
		$this->remember_events();
	}

	/**
	 * Keeps the list of events that somebody waits for. All others cost nothing.
	 */
	private function remember_events(): void {
		$active = array_filter( $this->webhooks->find_all(), static fn( array $row ): bool => 'active' === $row['status'] );
		update_option( self::EVENTS_OPTION, array_values( array_unique( array_merge( array(), ...array_values( array_column( $active, 'events' ) ) ) ) ), true );
	}

	/**
	 * Whether somebody waits for an event.
	 *
	 * @param string $event Its name.
	 */
	public static function is_used( string $event ): bool {
		return in_array( $event, (array) get_option( self::EVENTS_OPTION, array() ), true );
	}

	/**
	 * Something happened. The messages are sent later, so nobody waits for them.
	 *
	 * @param string               $event   Its name.
	 * @param array<string, mixed> $payload What happened.
	 */
	public function on_event( string $event, array $payload ): void {
		$message = null;
		foreach ( $this->webhooks->find_all() as $row ) {
			if ( 'active' === $row['status'] && in_array( $event, $row['events'], true ) ) {
				$message ??= $this->message->create( $event, $payload );
				$this->add( $row['id'], $message );
			}
		}
	}

	/**
	 * Adds one message to those that wait.
	 *
	 * @param int                                                                                                          $webhook_id To which address.
	 * @param array{delivery_id: string, event: string, occurred_at: string, api_version: int, data: array<string, mixed>} $message    From WebhookMessage.
	 */
	public function add( int $webhook_id, array $message ): void {
		$message = array( 'delivery_id' => wp_generate_uuid4() ) + $message;
		$this->deliveries->insert(
			array(
				'webhook_id'    => $webhook_id,
				'event'         => $message['event'],
				'delivery_key'  => $message['delivery_id'],
				'payload'       => $message,
				'status'        => 'waiting',
				'attempt_count' => 0,
				'next_try_at'   => gmdate( 'Y-m-d H:i:s' ),
			)
		);
		$this->jobs->add_once( SendWebhooksJob::KEY );
	}

	/**
	 * A webhook for people. Never its secret.
	 *
	 * @param array<string, mixed> $row The webhook.
	 * @return array<string, mixed>
	 */
	public static function describe( array $row ): array {
		return array(
			'id'            => $row['id'],
			'version'       => $row['lock_version'],
			'name'          => $row['name'],
			'url'           => $row['url'],
			'events'        => $row['events'],
			'status'        => $row['status'],
			'failure_count' => $row['failure_count'],
			'last_code'     => $row['last_code'],
			'last_sent_at'  => Moment::format( $row['last_sent_at'] ),
		);
	}
}
