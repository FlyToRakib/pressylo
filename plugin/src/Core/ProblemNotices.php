<?php
/**
 * Tells administrators what does not work.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Core;

use Pressylo\Extension\ModuleRegistry;
use Pressylo\Platform\Data\DatabaseUpdater;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Notices in wp-admin, only for people who manage plugins.
 */
final class ProblemNotices {

	/**
	 * What to tell about.
	 *
	 * @param ModuleRegistry  $modules  Modules that do not run.
	 * @param DatabaseUpdater $database Tables that are not complete.
	 */
	public function __construct(
		private readonly ModuleRegistry $modules,
		private readonly DatabaseUpdater $database,
	) {
	}

	/**
	 * Prints the notices.
	 */
	public function render(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		$database_problem = $this->database->get_problem();
		if ( '' !== $database_problem ) {
			/* translators: %s: what is missing, e.g. the name of a table. */
			$this->render_notice( sprintf( __( 'Pressylo is paused, because its database tables are not complete: %s. It tries again every 5 minutes. No data is lost.', 'pressylo' ), $database_problem ) );
		}
		if ( '' === $database_problem ) {
			// Asks every module for its parts, so a module that fails there is noticed, too.
			$actions = Plugin::get_registries()->actions;
			$actions->get_all();
			foreach ( $actions->get_problems() as $reason ) {
				/* translators: %s: technical reason. */
				$this->render_notice( sprintf( __( 'A part of Pressylo does not work: %s. All other parts keep working.', 'pressylo' ), $reason ) );
			}
		}
		foreach ( $this->modules->get_problems() as $module => $reason ) {
			/* translators: 1: name of a module, 2: technical reason. */
			$this->render_notice( sprintf( __( 'The Pressylo module "%1$s" is switched off, because it does not work: %2$s. All other modules keep working.', 'pressylo' ), $module, $this->explain( $reason ) ) );
		}
	}

	/**
	 * Turns a reason into words.
	 *
	 * @param string $reason Reason of the module registry.
	 */
	private function explain( string $reason ): string {
		if ( 'extension_api' === $reason ) {
			return __( 'it was made for another version of Pressylo. Update both', 'pressylo' );
		}
		if ( str_starts_with( $reason, 'needs:' ) ) {
			/* translators: %s: name of a module. */
			return sprintf( __( 'it needs the module "%s"', 'pressylo' ), substr( $reason, 6 ) );
		}
		return $reason;
	}

	/**
	 * Prints one notice.
	 *
	 * @param string $message What it says.
	 */
	private function render_notice( string $message ): void {
		echo '<div class="notice notice-error"><p>' . esc_html( $message ) . '</p></div>';
	}
}
