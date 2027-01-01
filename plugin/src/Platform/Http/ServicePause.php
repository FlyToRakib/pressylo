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
	 * Name of the option with the services that are paused now.
	 */
	private const PAUSED = 'pressylo_paused_services';

	/**
	 * These say it in their own place: AI, sources, pictures and pages behind links.
	 */
	private const TOLD_ELSEWHERE = '/^(ai_|ad_link_|picture_|source_|own_website$)/D';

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
	 * Services that do not answer now, for the owner.
	 *
	 * @return list<string> Sentences.
	 */
	public function find_problems(): array {
		$problems = array();
		foreach ( (array) get_option( self::PAUSED, array() ) as $service => $host ) {
			$seconds = $this->get_pause( (string) $service );
			if ( $seconds > 0 ) {
				/* translators: 1: address of a service, e.g. "api.example.com", 2: for example "5 minutes". */
				$problems[] = sprintf( __( '%1$s does not answer. We ask again in %2$s. What was meant for it waits until then.', 'pressylo' ), (string) $host, human_time_diff( time(), time() + $seconds ) );
			}
		}
		return $problems;
	}

	/**
	 * The service has answered.
	 *
	 * @param string $service Name of the service.
	 */
	public function report_success( string $service ): void {
		if ( $this->read( $service )['failures'] > 0 ) {
			delete_transient( $this->get_name( $service ) );
			$this->remember( $service, '' );
		}
	}

	/**
	 * The service has not answered. After a pause a single failure is enough
	 * for the next, longer one.
	 *
	 * @param string $service Name of the service.
	 * @param string $host    Where it is, e.g. "api.example.com".
	 */
	public function report_failure( string $service, string $host = '' ): void {
		$state = $this->read( $service );
		++$state['failures'];
		if ( $state['failures'] >= self::MOST_FAILURES ) {
			$pause                 = min( $state['failures'] - self::MOST_FAILURES, count( self::PAUSE_SECONDS ) - 1 );
			$state['paused_until'] = time() + self::PAUSE_SECONDS[ $pause ];
			$this->remember( $service, $host );
		}
		set_transient( $this->get_name( $service ), $state, DAY_IN_SECONDS );
	}

	/**
	 * Notes which services are paused, because they cannot be listed otherwise.
	 *
	 * @param string $service Name of the service.
	 * @param string $host    Where it is. Empty when it answers again.
	 */
	private function remember( string $service, string $host ): void {
		if ( 1 === preg_match( self::TOLD_ELSEWHERE, $service ) ) {
			return;
		}
		$known  = (array) get_option( self::PAUSED, array() );
		$paused = array_diff_key( $known, array( $service => true ) ) + ( '' === $host ? array() : array( $service => $host ) );
		if ( $paused !== $known ) {
			update_option( self::PAUSED, $paused, false );
		}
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
