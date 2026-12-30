<?php
/**
 * Shows in the admin area how Pressylo is doing.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Admin;

use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Platform\Newsroom\NewsroomAddress;
use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plain WordPress page. Works also when the Newsroom itself does not open.
 */
final class StatusPage {

	/**
	 * What is needed.
	 *
	 * @param ExtensionRegistries $registries All health checks.
	 * @param NewsroomAddress     $address    Where the Newsroom is.
	 */
	public function __construct(
		private readonly ExtensionRegistries $registries,
		private readonly NewsroomAddress $address,
	) {
	}

	/**
	 * Prints the page.
	 */
	public function render(): void {
		$page = array(
			'newsroom_url' => $this->address->get_url(),
			'checks'       => $this->run_checks(),
		);
		require dirname( PRESSYLO_FILE ) . '/templates/status.php';
	}

	/**
	 * Asks every module.
	 *
	 * @return list<array{label: string, problems: list<string>}>
	 */
	private function run_checks(): array {
		$results = array();
		foreach ( $this->registries->health_checks->get_all() as $check ) {
			try {
				$problems = ( $check->find_problems )();
			} catch ( Throwable $error ) {
				$problems = array( $error->getMessage() );
			}
			$results[] = array(
				'label'    => $check->label,
				'problems' => array_values( $problems ),
			);
		}
		return $results;
	}
}
