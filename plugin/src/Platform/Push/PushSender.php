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
	 * Requests at the same time.
	 */
	private const AT_ONCE = 50;

	/**
	 * Signatures by service. They are good for hours, a request takes seconds.
	 *
	 * @var array<string, string>
	 */
	private array $authorizations = array();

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
	 * @param array<string, mixed>                                          $payload   What the service worker gets.
	 * @param bool                                                          $is_urgent Whether a sleeping phone is woken.
	 * @return bool False when the device does not exist any more. Then it is forgotten.
	 * @throws RuntimeException When the service does not take it.
	 */
	public function send( array $device, array $payload, bool $is_urgent ): bool {
		$request = $this->prepare( $device, $payload, $is_urgent, self::KEEP_SECONDS );
		$answer  = $this->client->request( self::name_service( $device ), 'POST', $request['url'], $request['headers'], $request['body'] );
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
	 * Sends the same to many devices at once.
	 *
	 * @param list<array{id: int, endpoint: string, key: string, secret: string}> $devices      Devices.
	 * @param array<string, mixed>                                                $payload      What the service worker gets.
	 * @param bool                                                                $is_urgent    Whether a sleeping phone is woken.
	 * @param int                                                                 $keep_seconds How long a service keeps it.
	 * @return array{sent: list<int>, gone: list<int>} Ids of devices. The others did not get it now.
	 */
	public function send_many( array $devices, array $payload, bool $is_urgent, int $keep_seconds ): array {
		$groups = array();
		$result = array(
			'sent' => array(),
			'gone' => array(),
		);
		foreach ( $devices as $device ) {
			try {
				$groups[ self::name_service( $device ) ][ $device['id'] ] = $this->prepare( $device, $payload, $is_urgent, $keep_seconds );
			} catch ( PushEncryptionException ) {
				// Its keys are wrong, so it can never get anything.
				$result['gone'][] = $device['id'];
			}
		}
		foreach ( $groups as $service => $requests ) {
			foreach ( array_chunk( $requests, self::AT_ONCE, true ) as $part ) {
				foreach ( $this->client->request_many( $service, $part ) as $id => $answer ) {
					$status = is_array( $answer ) ? $answer['status'] : 0;
					if ( in_array( $status, array( 404, 410 ), true ) ) {
						$result['gone'][] = (int) $id;
					} elseif ( $status >= 200 && $status < 300 ) {
						$result['sent'][] = (int) $id;
					}
				}
			}
		}
		return $result;
	}

	/**
	 * Name of a service, so one that is down does not stop the others.
	 *
	 * @param array{id: int, endpoint: string, key: string, secret: string} $device Device.
	 */
	private static function name_service( array $device ): string {
		return 'push-' . strtolower( (string) wp_parse_url( $device['endpoint'], PHP_URL_HOST ) );
	}

	/**
	 * The request for one device.
	 *
	 * @param array{id: int, endpoint: string, key: string, secret: string} $device       Device.
	 * @param array<string, mixed>                                          $payload      What the service worker gets.
	 * @param bool                                                          $is_urgent    Whether a sleeping phone is woken.
	 * @param int                                                           $keep_seconds How long a service keeps it.
	 * @return array{method: string, url: string, headers: array<string, string>, body: string}
	 */
	private function prepare( array $device, array $payload, bool $is_urgent, int $keep_seconds ): array {
		$origin                            = 'https://' . strtolower( (string) wp_parse_url( $device['endpoint'], PHP_URL_HOST ) );
		$this->authorizations[ $origin ] ??= ( new VapidAuthorization( $this->key->get(), self::get_contact() ) )->create_header( $device['endpoint'], time() );
		return array(
			'method'  => 'POST',
			'url'     => $device['endpoint'],
			'headers' => array(
				'Authorization'    => $this->authorizations[ $origin ],
				'Content-Encoding' => 'aes128gcm',
				'Content-Type'     => 'application/octet-stream',
				'TTL'              => (string) $keep_seconds,
				'Urgency'          => $is_urgent ? 'high' : 'normal',
			),
			'body'    => PushMessageEncryptor::encrypt( (string) wp_json_encode( $payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ), (string) Base64Url::decode( $device['key'] ), (string) Base64Url::decode( $device['secret'] ) ),
		);
	}

	/**
	 * Where a push service can find us when something is wrong.
	 */
	private static function get_contact(): string {
		return str_starts_with( home_url(), 'https://' ) ? home_url() : 'mailto:' . get_option( 'admin_email' );
	}
}
