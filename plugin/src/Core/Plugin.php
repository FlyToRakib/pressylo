<?php
/**
 * Start of Pressylo.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Core;

use LogicException;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\ModuleRegistry;
use Pressylo\Platform\Commands\PressyloCommand;
use Pressylo\Platform\Data\DatabaseUpdater;
use Pressylo\Platform\Jobs\RecurringJobs;
use WP_Error;
use WP_REST_Request;
use WP_REST_Server;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads modules and nothing else. On a normal page of the website this reads
 * one option that WordPress has loaded already.
 */
final class Plugin {

	/**
	 * Services of this request.
	 *
	 * @var Container|null
	 */
	private static ?Container $container = null;

	/**
	 * Called once by the main file.
	 */
	public static function start(): void {
		register_activation_hook( PRESSYLO_FILE, array( Lifecycle::class, 'activate' ) );
		register_deactivation_hook( PRESSYLO_FILE, array( Lifecycle::class, 'deactivate' ) );

		self::$container = new Container();
		self::$container->set_factory( ExtensionRegistries::class, static fn(): ExtensionRegistries => new ExtensionRegistries( self::fill_registries( ... ) ) );
		if ( ! self::is_simple_page() ) {
			// Must be loaded before "plugins_loaded", so all plugins agree on its newest copy.
			require_once dirname( PRESSYLO_FILE ) . '/vendor/woocommerce/action-scheduler/action-scheduler.php';
		}
		add_action( 'plugins_loaded', array( self::class, 'load_modules' ), 5 );
	}

	/**
	 * Collects the modules, makes sure their tables exist, and starts them.
	 */
	public static function load_modules(): void {
		$container = self::get_container();
		$modules   = $container->get( ModuleRegistry::class );
		OwnModules::add( $modules );

		/**
		 * Lets add-ons add their modules.
		 *
		 * @param ModuleRegistry $modules All modules.
		 */
		do_action( 'pressylo_register_modules', $modules );

		if ( ! self::is_simple_page() ) {
			if ( defined( 'WP_CLI' ) && WP_CLI ) {
				// Also when the tables are not complete: one command repairs them.
				\WP_CLI::add_command( 'pressylo', PressyloCommand::class );
			}
			add_action( 'admin_notices', array( $container->get( ProblemNotices::class ), 'render' ) );
			if ( ! $container->get( DatabaseUpdater::class )->is_up_to_date() ) {
				// Everything else waits until the tables are complete.
				add_action( 'init', array( self::class, 'update_database' ), 1 );
				return;
			}
		}

		self::start_modules();
	}

	/**
	 * Lets the modules connect with WordPress.
	 */
	private static function start_modules(): void {
		$container = self::get_container();
		$container->get( ModuleRegistry::class )->start_all( $container );

		/**
		 * Pressylo is ready.
		 *
		 * @param Container $container Services.
		 */
		do_action( 'pressylo_loaded', $container );
	}

	/**
	 * Makes or changes tables, then starts the modules. So the person whose
	 * request came first notices nothing.
	 */
	public static function update_database(): void {
		if ( ! self::get_container()->get( DatabaseUpdater::class )->update() ) {
			add_filter( 'rest_pre_dispatch', array( self::class, 'ask_for_patience' ), 10, 3 );
			return;
		}
		RecurringJobs::schedule();
		self::start_modules();
	}

	/**
	 * Answers our addresses while another request changes the tables.
	 *
	 * @param mixed                                 $answer  Answer so far.
	 * @param WP_REST_Server                        $server  Not needed.
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 */
	public static function ask_for_patience( mixed $answer, WP_REST_Server $server, WP_REST_Request $request ): mixed {
		return str_starts_with( $request->get_route(), '/pressylo/' ) ? new WP_Error( 'updating', __( 'The Newsroom is being updated. Please try again in a moment.', 'pressylo' ), array( 'status' => 503 ) ) : $answer;
	}

	/**
	 * Services of this request.
	 *
	 * @throws LogicException Before the plugin was started.
	 */
	public static function get_container(): Container {
		return self::$container ?? throw new LogicException( 'Pressylo is not started.' );
	}

	/**
	 * Everything that modules have added.
	 */
	public static function get_registries(): ExtensionRegistries {
		$registries = self::get_container()->get( ExtensionRegistries::class );
		$registries->load();
		return $registries;
	}

	/**
	 * Lets each module add its parts.
	 *
	 * @param ExtensionRegistries $registries Empty ones.
	 * @throws LogicException Before "init", because names cannot be translated yet.
	 */
	private static function fill_registries( ExtensionRegistries $registries ): void {
		if ( ! did_action( 'init' ) ) {
			throw new LogicException( 'The registries are ready after "init".' );
		}
		self::get_container()->get( ModuleRegistry::class )->register_all( $registries, self::get_container() );
	}

	/**
	 * Whether nothing but the hooks of the modules is needed: somebody looks at
	 * a page of the website or opens the Newsroom, and the tables fit to the
	 * files. After an update the first request does everything, whoever sends it.
	 */
	private static function is_simple_page(): bool {
		return self::is_website_page() && str_starts_with( self::get_container()->get( Installation::class )->get_database_version(), PRESSYLO_VERSION . ':' );
	}

	/**
	 * Whether this request is neither for the admin area nor for the REST API,
	 * a scheduled task or a command.
	 */
	private static function is_website_page(): bool {
		if ( is_admin() || is_login() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) || 'cli' === PHP_SAPI ) {
			return false;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only looks at the kind of request. Nothing is changed or shown.
		// "rest_route" is the form without nice addresses.
		if ( isset( $_GET['rest_route'] ) ) {
			return false;
		}
		// phpcs:enable
		$address = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		return ! str_contains( $address, '/' . rest_get_url_prefix() . '/' );
	}
}
