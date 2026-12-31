<?php
/**
 * What a new newspaper should do next.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Setup;

use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Accounts\StaffAccounts;
use Pressylo\Platform\Auth\TwoFactorMethodRepository;
use Pressylo\Platform\Health\ServerHealth;
use Pressylo\Platform\Mail\EmailLogEntryRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads what is really there. Nobody has to tick anything.
 */
final class NextSteps {

	/**
	 * What is needed.
	 *
	 * @param EmailLogEntryRepository   $emails   Whether one arrived at the service.
	 * @param TwoFactorMethodRepository $methods  Second step of the person.
	 * @param StaffAccounts             $accounts The team.
	 */
	public function __construct(
		private readonly EmailLogEntryRepository $emails,
		private readonly TwoFactorMethodRepository $methods,
		private readonly StaffAccounts $accounts,
	) {
	}

	/**
	 * All steps with their state.
	 *
	 * @param Actor $actor Who is asking.
	 * @return list<array{key: string, label: string, path: string, is_done: bool}>
	 */
	public function get_all( Actor $actor ): array {
		$privacy_id = (int) get_option( 'wp_page_for_privacy_policy' );
		$steps      = array(
			self::describe( 'article', __( 'Write your first article', 'pressylo' ), 'articles', self::has_own_article() ),
			self::describe( 'email', __( 'Send yourself a test email', 'pressylo' ), 'settings/email', in_array( 'sent', $this->emails->get_last_states( 20 ), true ) ),
			self::describe( 'second_step', __( 'Protect your account with a second step', 'pressylo' ), 'my-account/security', array() !== $this->methods->count_by_type( $actor->user_id ) ),
			self::describe( 'people', __( 'Invite your team', 'pressylo' ), 'people', count( $this->accounts->list( '', '', '', 1 )['items'] ) > 1 ),
			self::describe( 'privacy', __( 'Complete the privacy page', 'pressylo' ), $privacy_id ? "pages/{$privacy_id}" : 'pages', $privacy_id && 'publish' === get_post_status( $privacy_id ) ),
		);
		/**
		 * Lets modules add their own steps.
		 *
		 * @param list<array{key: string, label: string, path: string, is_done: bool}> $steps Steps so far.
		 */
		$steps   = array_values( (array) apply_filters( 'pressylo_next_steps', $steps ) );
		$steps[] = self::describe( 'backup', __( 'Keep copies of the website, at your host or with a plugin', 'pressylo' ), '', ServerHealth::has_backup_plugin() );
		return $steps;
	}

	/**
	 * One step.
	 *
	 * @param string $key     Name in code.
	 * @param string $label   What to do.
	 * @param string $path    Screen of the Newsroom. Empty for none.
	 * @param bool   $is_done Whether it is done.
	 * @return array{key: string, label: string, path: string, is_done: bool}
	 */
	public static function describe( string $key, string $label, string $path, bool $is_done ): array {
		return array(
			'key'     => $key,
			'label'   => $label,
			'path'    => $path,
			'is_done' => $is_done,
		);
	}

	/**
	 * Whether there is a published article that is neither the greeting of
	 * WordPress nor a sample.
	 */
	public static function has_own_article(): bool {
		return array() !== get_posts(
			array(
				'post_type'        => 'post',
				'post_status'      => 'publish',
				'numberposts'      => 1,
				'fields'           => 'ids',
				'exclude'          => array( 1 ), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- The greeting of WordPress has always this number.
				'meta_query'       => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- One row, only for the owner.
					array(
						'key'     => 'pressylo_sample',
						'compare' => 'NOT EXISTS',
					),
				),
				'suppress_filters' => true, // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.SuppressFilters_suppress_filters -- Languages do not matter here.
			)
		);
	}
}
