<?php
/**
 * Hands messages to the push services of the browsers.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Push;

use Pressylo\Platform\Crypto\Base64Url;
use Pressylo\Platform\Http\HttpClient;
use RuntimeException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The service only sees the encrypted message and the address of the device.
 */
final class PushSender {

	/**
	 * Seconds that a service keeps a message for a device that is off.
	 */
	private const KEEP_SECONDS = 4 * HOUR_IN_SECONDS;

	/**
	 * What is needed.
	 *
	 * @param PushKey                    $key     Signs.
	 * @param HttpClient                 $client  Sends requests.
	 * @param PushSubscriptionRepository $devices Devices.
	 */
	public function __construct(
		private readonly PushKey $key,
		private readonly HttpClient $client,
		private readonly PushSubscriptionRepository $devices,
	) {
	}

	/**
	 * Sends to one device.
	 *
	 * @param array{id: int, endpoint: string, key: string, secret: string} $device    Device.
	 * @param array<string, mixed>                                                  $payload   What the service worker gets.
	 * @param bool                                                                  $is_urgent Whether a sleeping phone is woken.
	 * @return bool False when the device does not exist any more. Then it is forgotten.
	 * @throws RuntimeException When the service does not take it.
	 */
	public function send( array $device, array $payload, bool $is_urgent ): bool {
		$answer = $this->client->request(
			'push-' . strtolower( (string) wp_parse_url( $device['endpoint'], PHP_URL_HOST ) ),
			'POST',
			$device['endpoint'],
			array(
				'Authorization'    => ( new VapidAuthorization( $this->key->get(), self::get_contact() ) )->create_header( $device['endpoint'], time() ),
				'Content-Encoding' => 'aes128gcm',
				'Content-Type'     => 'application/octet-stream',
				'TTL'              => (string) self::KEEP_SECONDS,
				'Urgency'          => $is_urgent ? 'high' : 'normal',
			),
			PushMessageEncryptor::encrypt( (string) wp_json_encode( $payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ), (string) Base64Url::decode( $device['key'] ), (string) Base64Url::decode( $device['secret'] ) )
		);
		if ( in_array( $answer['status'], array( 404, 410 ), true ) ) {
			$this->devices->delete( $device['id'] );
			return false;
		}
		if ( $answer['status'] < 200 || $answer['status'] >= 300 ) {
			/* translators: %d: number of the error. */
			throw new RuntimeException( esc_html( sprintf( __( 'The push service of the browser answered with error %d.', 'pressylo' ), $answer['status'] ) ) );
		}
		return true;
	}

	/**
	 * Where a push service can find us when something is wrong.
	 */
	private static function get_contact(): string {
		return str_starts_with( home_url(), 'https://' ) ? home_url() : 'mailto:' . get_option( 'admin_email' );
	}
}
