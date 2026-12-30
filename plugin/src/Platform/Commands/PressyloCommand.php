<?php
/**
 * Commands for the server.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Commands;

use Pressylo\Core\Plugin;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\ActionRunner;
use Pressylo\Platform\Data\DatabaseUpdater;
use Pressylo\Platform\Jobs\JobRunner;
use Pressylo\Platform\Jobs\RecurringJobs;
use WP_CLI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Runs Pressylo from the command line.
 */
final class PressyloCommand {

	/**
	 * Runs the jobs whose time has come. For a real cron, every minute.
	 *
	 * ## EXAMPLES
	 *
	 *     wp pressylo run-jobs
	 *
	 * @subcommand run-jobs
	 */
	public function run_jobs(): void {
		$container = Plugin::get_container();
		$container->get( RecurringJobs::class )->run_due();
		$count = $container->get( JobRunner::class )->run_due( 50 );
		/* translators: %s: number of jobs. */
		WP_CLI::success( sprintf( __( 'Turns of jobs: %s', 'pressylo' ), number_format_i18n( $count ) ) );
	}

	/**
	 * Makes or repairs the tables.
	 *
	 * ## EXAMPLES
	 *
	 *     wp pressylo update-database
	 *
	 * @subcommand update-database
	 */
	public function update_database(): void {
		$updater = Plugin::get_container()->get( DatabaseUpdater::class );
		if ( ! $updater->update( true ) ) {
			WP_CLI::error( $updater->get_problem() );
		}
		WP_CLI::success( __( 'All tables are complete.', 'pressylo' ) );
	}

	/**
	 * Prints all actions with their schemas as JSON, e.g. for the types of the app.
	 *
	 * ## EXAMPLES
	 *
	 *     wp pressylo describe-actions
	 *
	 * @subcommand describe-actions
	 */
	public function describe_actions(): void {
		$actions = array_map(
			static function ( Action $action ): array {
				$definition = $action->get_definition();
				return array(
					'name'          => $definition->name,
					'http_method'   => $definition->get_http_method(),
					'input_schema'  => $definition->input_schema,
					'output_schema' => $definition->output_schema,
				);
			},
			array_values( Plugin::get_registries()->actions->get_all() )
		);
		WP_CLI::line( (string) wp_json_encode( $actions, JSON_UNESCAPED_SLASHES ) );
	}

	/**
	 * Runs an action, with the rights of the user given by --user.
	 *
	 * ## OPTIONS
	 *
	 * <name>
	 * : Name of the action, e.g. "platform.get_health".
	 *
	 * [--input=<json>]
	 * : Its fields.
	 *
	 * ## EXAMPLES
	 *
	 *     wp pressylo run-action platform.get_health --user=1
	 *
	 * @subcommand run-action
	 *
	 * @param list<string>          $names   Name of the action.
	 * @param array<string, string> $options Its input.
	 */
	public function run_action( array $names, array $options ): void {
		$input = json_decode( $options['input'] ?? '{}', true );
		if ( ! is_array( $input ) ) {
			WP_CLI::error( __( 'The input is not JSON.', 'pressylo' ) );
		}
		try {
			$result = Plugin::get_container()->get( ActionRunner::class )->run( $names[0], $input, Actor::for_user( get_current_user_id(), Surface::System ) );
			WP_CLI::line( (string) wp_json_encode( $result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
		} catch ( ActionException $error ) {
			WP_CLI::error( wp_specialchars_decode( $error->getMessage(), ENT_QUOTES ) . ( $error->details ? ' ' . wp_json_encode( $error->details ) : '' ) );
		}
	}
}
