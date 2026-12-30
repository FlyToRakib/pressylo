<?php
/**
 * Rules for accounts of readers.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Readers;

use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\DefaultRoles;
use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Access\Role;
use Pressylo\Platform\Accounts\AccountStatus;
use Pressylo\Platform\Accounts\SendAccountEmailJob;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Auth\UserSessionRepository;
use Pressylo\Platform\Events\Events;
use Pressylo\Platform\Jobs\JobRunner;
use Pressylo\Platform\Limits\RateLimiter;
use WP_Error;
use WP_User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An account of a reader has the role "Reader" and nothing else. It is never
 * made by a program, and its role is never read from a request.
 */
final class Readers {

	/**
	 * How long somebody has to confirm the email address.
	 */
	public const DAYS_TO_CONFIRM = 7;

	private const EMAILS_AN_HOUR = 3;

	/**
	 * What is needed.
	 *
	 * @param ReaderRepository       $readers  All of them.
	 * @param SavedArticleRepository $saved    Saved articles.
	 * @param ReaderFollowRepository $follows  What they follow.
	 * @param UserSessionRepository  $sessions Signed-in browsers.
	 * @param ReaderSettings         $settings What happens to comments.
	 * @param RateLimiter            $limiter  Counts emails.
	 * @param JobRunner              $jobs     The background.
	 */
	public function __construct(
		private readonly ReaderRepository $readers,
		private readonly SavedArticleRepository $saved,
		private readonly ReaderFollowRepository $follows,
		private readonly UserSessionRepository $sessions,
		private readonly ReaderSettings $settings,
		private readonly RateLimiter $limiter,
		private readonly JobRunner $jobs,
	) {
	}

	/**
	 * Whether strangers can make an account: the module and WordPress's own
	 * setting "Anyone can register" must be on.
	 */
	public static function is_open(): bool {
		return (bool) get_option( 'users_can_register' );
	}

	/**
	 * Whether somebody is only a reader. People of the staff are not.
	 *
	 * @param WP_User $user A user.
	 */
	public static function is_reader( WP_User $user ): bool {
		return array( Role::PREFIX . DefaultRoles::READER ) === array_values( $user->roles ) && ! Policy::is_administrator( $user );
	}

	/**
	 * Makes an account, or writes to the one that exists. The visitor hears the
	 * same in both cases.
	 *
	 * @param string $email Address of the visitor.
	 * @param string $name  Name for comments.
	 * @param Actor  $actor The visitor.
	 * @return int The new account. 0 when there is none.
	 * @throws ActionException When another plugin refuses it.
	 */
	public function register( string $email, string $name, Actor $actor ): int {
		if ( $this->limiter->count( 'reader_email:' . strtolower( $email ), self::EMAILS_AN_HOUR, HOUR_IN_SECONDS ) > 0 || wp_check_comment_disallowed_list( $name, $email, '', '', $actor->address, '' ) ) {
			return 0;
		}
		$user = get_user_by( 'email', $email );
		if ( $user ) {
			// As much work as for a new account. Otherwise the time tells who has one.
			wp_hash_password( $email );
			$this->write_to( $user->ID, ReaderRepository::UNCONFIRMED === $this->readers->get_status( $user->ID ) ? SendAccountEmailJob::REGISTRATION : SendAccountEmailJob::PASSWORD_RESET );
			return 0;
		}
		$user_id = $this->create( $email );
		wp_update_user(
			array(
				'ID'           => $user_id,
				'display_name' => $name,
				'nickname'     => $name,
			)
		);
		$this->write_to( $user_id, SendAccountEmailJob::REGISTRATION );
		return $user_id;
	}

	/**
	 * Lets WordPress make the account, so its filters and other plugins can
	 * refuse. Our own email replaces the one of WordPress.
	 *
	 * @param string $email Address of the visitor.
	 * @throws ActionException When it is refused.
	 */
	private function create( string $email ): int {
		$role     = static fn(): string => Role::PREFIX . DefaultRoles::READER;
		$priority = has_action( 'register_new_user', 'wp_send_new_user_notifications' );
		add_filter( 'pre_option_default_role', $role, 99 );
		remove_action( 'register_new_user', 'wp_send_new_user_notifications', (int) $priority );
		try {
			$result = register_new_user( 'reader-' . strtolower( wp_generate_password( 12, false ) ), $email );
		} finally {
			remove_filter( 'pre_option_default_role', $role, 99 );
			if ( false !== $priority ) {
				add_action( 'register_new_user', 'wp_send_new_user_notifications', (int) $priority );
			}
		}
		if ( $result instanceof WP_Error ) {
			throw new ActionException( 'registration_refused', esc_html( wp_strip_all_tags( $result->get_error_message() ) ), 409 );
		}
		$this->readers->set_status( $result, ReaderRepository::UNCONFIRMED );
		return $result;
	}

	/**
	 * Sends a link with which somebody chooses a password.
	 *
	 * @param int    $user_id WordPress user.
	 * @param string $kind    See SendAccountEmailJob.
	 */
	private function write_to( int $user_id, string $kind ): void {
		$this->jobs->add(
			SendAccountEmailJob::KEY,
			array(
				'kind'    => $kind,
				'user_id' => $user_id,
			),
			0,
			JobRunner::PRIORITY_URGENT
		);
	}

	/**
	 * Somebody has chosen a password with the link from the email, so the
	 * address is right.
	 *
	 * @param int $user_id WordPress user.
	 */
	public function confirm( int $user_id ): void {
		if ( $this->readers->set_status( $user_id, ReaderRepository::ACTIVE, ReaderRepository::UNCONFIRMED ) ) {
			Events::send( 'reader_registered', array( 'user_id' => $user_id ), Actor::for_system() );
		}
	}

	/**
	 * Follows the roles of WordPress.
	 *
	 * @param int    $user_id  WordPress user.
	 * @param string $role     Role that was given or taken.
	 * @param bool   $is_given Whether it was given.
	 */
	public function follow_role( int $user_id, string $role, bool $is_given ): void {
		$is_reader = Role::PREFIX . DefaultRoles::READER === $role;
		if ( $is_given && $is_reader ) {
			$this->readers->add( $user_id, ReaderRepository::ACTIVE );
		} elseif ( $is_reader ) {
			$this->readers->forget( $user_id );
		}
	}

	/**
	 * An account that somebody of the staff may change here.
	 *
	 * @param int $user_id WordPress user.
	 * @throws ActionException When there is none, or it is more than a reader.
	 */
	public function find( int $user_id ): WP_User {
		$user = get_userdata( $user_id );
		if ( ! $user || '' === $this->readers->get_status( $user_id ) ) {
			throw ActionException::not_found();
		}
		if ( ! self::is_reader( $user ) ) {
			throw new ActionException( 'not_only_a_reader', esc_html__( 'This person has other roles, too. Please use "People".', 'pressylo' ), 409 );
		}
		return $user;
	}

	/**
	 * Closes an account at once. The rest is removed in the background, because
	 * somebody can have thousands of comments.
	 *
	 * @param WP_User $user The account.
	 * @throws ActionException When it owns articles or pages.
	 */
	public function start_deletion( WP_User $user ): void {
		if ( count_user_posts( $user->ID, 'any' ) > 0 ) {
			throw new ActionException( 'account_has_content', esc_html__( 'This account owns articles or files. Please ask an administrator to delete it in WordPress.', 'pressylo' ), 409 );
		}
		AccountStatus::Suspended->save( $user->ID );
		$this->readers->set_status( $user->ID, ReaderRepository::LEAVING );
		$this->sessions->end_all_with_programs( $user->ID );
		$this->jobs->add_once( DeleteReadersJob::KEY );
	}

	/**
	 * Removes accounts that are leaving, and those that were never confirmed.
	 *
	 * @param callable(): bool $must_pause Whether the time is over.
	 * @return bool Whether nothing is left.
	 */
	public function delete_waiting( callable $must_pause ): bool {
		require_once ABSPATH . 'wp-admin/includes/user.php';
		$soon = gmdate( 'Y-m-d H:i:s', time() + DAY_IN_SECONDS );
		$late = gmdate( 'Y-m-d H:i:s', time() - self::DAYS_TO_CONFIRM * DAY_IN_SECONDS );
		foreach ( array(
			ReaderRepository::LEAVING     => $soon,
			ReaderRepository::UNCONFIRMED => $late,
		) as $status => $before ) {
			$ids = $this->readers->find_old( $status, $before, 100 );
			while ( $ids ) {
				foreach ( $ids as $user_id ) {
					if ( $must_pause() || ! $this->remove_comments( $user_id, $must_pause ) ) {
						return false;
					}
					$user = get_userdata( $user_id );
					if ( $user && self::is_reader( $user ) && 0 === (int) count_user_posts( $user_id, 'any' ) ) {
						wp_delete_user( $user_id );
					}
					// Also when somebody has given it another role in the meantime.
					$this->readers->forget( $user_id );
				}
				$ids = $this->readers->find_old( $status, $before, 100 );
			}
		}
		return true;
	}

	/**
	 * Deletes comments, or takes everything personal out of them.
	 *
	 * @param int              $user_id    WordPress user.
	 * @param callable(): bool $must_pause Whether the time is over.
	 * @return bool Whether all are done.
	 */
	private function remove_comments( int $user_id, callable $must_pause ): bool {
		$last = array();
		do {
			$ids = get_comments(
				array(
					'user_id' => $user_id,
					'fields'  => 'ids',
					'number'  => 100,
					'status'  => 'any',
					'orderby' => 'comment_ID',
				)
			);
			if ( ! is_array( $ids ) || $ids === $last ) {
				// Another plugin keeps them as they are.
				return true;
			}
			$last = $ids;
			foreach ( $ids as $id ) {
				if ( $must_pause() ) {
					return false;
				}
				if ( $this->settings->deletes_comments() ) {
					wp_delete_comment( (int) $id, true );
					continue;
				}
				wp_update_comment(
					array(
						'comment_ID'           => (int) $id,
						'user_id'              => 0,
						'comment_author'       => __( 'Former reader', 'pressylo' ),
						'comment_author_email' => '',
						'comment_author_url'   => '',
						'comment_author_IP'    => '',
						'comment_agent'        => '',
					)
				);
			}
		} while ( $ids );
		return true;
	}

	/**
	 * Forgets what we know about somebody whose account is gone.
	 *
	 * @param int $user_id WordPress user.
	 */
	public function forget( int $user_id ): void {
		$this->readers->forget( $user_id );
		$this->saved->forget( 'user_id', $user_id );
		$this->follows->forget_user( $user_id );
	}
}
