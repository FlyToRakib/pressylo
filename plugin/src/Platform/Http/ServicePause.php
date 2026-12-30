<?php
/**
 * Pauses a service that does not answer.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Http;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * After five failures in a row a service is left alone for a while. So a mail
 * or AI service that is down cannot make every page wait.
 */
final class ServicePause {

	private const MOST_FAILURES = 5;

	/**
	 * Length of the first, second and later pauses.
	 */
	private const PAUSE_SECONDS = array( 60, 300, 900, 3600 );

	/**
	 * Seconds until a service may be asked again.
	 *
	 * @param string $service Name of the service.
	 * @return int 0 when it may be asked now.
	 */
	public function get_pause( string $service ): int {
		return max( 0, $this->read( $service )['paused_until'] - time() );
	}

	/**
	 * The service has answered.
	 *
	 * @param string $service Name of the service.
	 */
	public function report_success( string $service ): void {
		if ( $this->read( $service )['failures'] > 0 ) {
			delete_transient( $this->get_name( $service ) );
		}
	}

	/**
	 * The service has not answered. After a pause a single failure is enough
	 * for the next, longer one.
	 *
	 * @param string $service Name of the service.
	 */
	public function report_failure( string $service ): void {
		$state = $this->read( $service );
		++$state['failures'];
		if ( $state['failures'] >= self::MOST_FAILURES ) {
			$pause                 = min( $state['failures'] - self::MOST_FAILURES, count( self::PAUSE_SECONDS ) - 1 );
			$state['paused_until'] = time() + self::PAUSE_SECONDS[ $pause ];
		}
		set_transient( $this->get_name( $service ), $state, DAY_IN_SECONDS );
	}

	/**
	 * State of a service.
	 *
	 * @param string $service Name of the service.
	 * @return array{failures: int, paused_until: int}
	 */
	private function read( string $service ): array {
		$state = get_transient( $this->get_name( $service ) );
		return array(
			'failures'     => is_array( $state ) ? (int) $state['failures'] : 0,
			'paused_until' => is_array( $state ) ? (int) $state['paused_until'] : 0,
		);
	}

	/**
	 * Name of the transient.
	 *
	 * @param string $service Name of the service.
	 */
	private function get_name( string $service ): string {
		return "pressylo_service_{$service}";
	}
}
