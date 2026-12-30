<?php
/**
 * Looks every hour whether something is broken.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Health;

use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Events\Events;
use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Remembers what is known, so nobody hears about the same problem every hour.
 */
final class ProblemWatch {

	private const OPTION = 'pressylo_known_problems';

	/**
	 * What is needed.
	 *
	 * @param ExtensionRegistries $registries All checks.
	 */
	public function __construct( private readonly ExtensionRegistries $registries ) {
	}

	/**
	 * Tells about new problems.
	 */
	public function look(): void {
		$known = (array) get_option( self::OPTION, array() );
		$found = array();
		foreach ( $this->registries->health_checks->get_all() as $check ) {
			if ( $check->is_advice ) {
				continue;
			}
			try {
				$problems = ( $check->find_problems )();
			} catch ( Throwable $error ) {
				$problems = array( $error->getMessage() );
			}
			if ( ! $problems ) {
				continue;
			}
			$found[] = $check->key;
			if ( ! in_array( $check->key, $known, true ) ) {
				Events::send(
					'service_needs_help',
					array(
						'check'   => $check->key,
						'label'   => $check->label,
						'problem' => $problems[0],
					),
					Actor::for_system()
				);
			}
		}
		if ( $found !== $known ) {
			update_option( self::OPTION, $found, false );
		}
	}
}
