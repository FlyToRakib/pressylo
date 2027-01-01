<?php
/**
 * Writes down what happens outside of our actions.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Audit;

use Closure;
use Pressylo\Core\Container;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Actions\ActionRunner;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Errors\ErrorReporter;
use Throwable;
use WP_Comment;
use WP_Post;
use WP_Term;
use WP_Theme;
use WP_User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The admin area of WordPress, its REST API and other plugins change posts,
 * people and settings as well. While one of our actions runs, nothing is
 * written here, because the action writes its own entry.
 */
final class WordPressChanges {

	/**
	 * Hook, and how many values it gives.
	 */
	private const HOOKS = array(
		'wp_after_insert_post'          => 4,
		'deleted_post'                  => 2,
		'created_term'                  => 3,
		'edited_term'                   => 3,
		'delete_term'                   => 4,
		'user_register'                 => 1,
		'profile_update'                => 2,
		'deleted_user'                  => 3,
		'set_user_role'                 => 3,
		'wp_login'                      => 2,
		'wp_logout'                     => 1,
		'after_password_reset'          => 1,
		'pressylo_account_device_added' => 1,
		'transition_comment_status'     => 3,
		'activated_plugin'              => 1,
		'deactivated_plugin'            => 1,
		'deleted_plugin'                => 2,
		'upgrader_process_complete'     => 2,
		'switch_theme'                  => 3,
		'updated_option'                => 3,
	);

	/**
	 * Settings of WordPress that matter for a newspaper.
	 */
	private const OPTIONS = array( 'admin_email', 'blog_public', 'blogdescription', 'blogname', 'date_format', 'default_comment_status', 'default_role', 'home', 'page_for_posts', 'page_on_front', 'permalink_structure', 'posts_per_page', 'show_on_front', 'siteurl', 'time_format', 'timezone_string', 'users_can_register', 'WPLANG' );

	/**
	 * What is needed.
	 *
	 * @param ActionRunner  $runner    Tells whether an action is running.
	 * @param AuditLog      $audit_log The log.
	 * @param Database      $database  Transactions.
	 * @param ErrorReporter $errors    Remembers errors, so WordPress goes on.
	 */
	public function __construct(
		private readonly ActionRunner $runner,
		private readonly AuditLog $audit_log,
		private readonly Database $database,
		private readonly ErrorReporter $errors,
	) {
	}

	/**
	 * Listens. Nothing is made before something happens.
	 *
	 * @param Container $container Services.
	 */
	public static function register( Container $container ): void {
		foreach ( self::HOOKS as $hook => $count ) {
			// After WordPress has saved the version of a post.
			add_action( $hook, static fn( mixed ...$values ) => $container->get( self::class )->hear( $hook, array_values( $values ) ), 20, $count );
		}
	}

	/**
	 * Names of what is written here.
	 *
	 * @return array<string, string>
	 */
	public static function get_labels(): array {
		return array(
			'wordpress.create_post'       => __( 'Created', 'pressylo' ),
			'wordpress.update_post'       => __( 'Changed', 'pressylo' ),
			'wordpress.trash_post'        => __( 'Moved to trash', 'pressylo' ),
			'wordpress.restore_post'      => __( 'Restored from trash', 'pressylo' ),
			'wordpress.delete_post'       => __( 'Deleted forever', 'pressylo' ),
			'wordpress.create_term'       => __( 'Section or topic created', 'pressylo' ),
			'wordpress.update_term'       => __( 'Section or topic changed', 'pressylo' ),
			'wordpress.delete_term'       => __( 'Section or topic deleted', 'pressylo' ),
			'wordpress.create_user'       => __( 'Account created', 'pressylo' ),
			'wordpress.update_user'       => __( 'Account changed', 'pressylo' ),
			'wordpress.delete_user'       => __( 'Account deleted', 'pressylo' ),
			'wordpress.change_role'       => __( 'Role changed', 'pressylo' ),
			'wordpress.change_password'   => __( 'Password changed', 'pressylo' ),
			'wordpress.sign_in'           => __( 'Signed in', 'pressylo' ),
			'wordpress.sign_out'          => __( 'Signed out', 'pressylo' ),
			'wordpress.reset_password'    => __( 'New password after a forgotten one', 'pressylo' ),
			'wordpress.use_new_device'    => __( 'Signed in on a new device', 'pressylo' ),
			'wordpress.decide_comment'    => __( 'Decided about a comment', 'pressylo' ),
			'wordpress.lock_account'      => __( 'Account locked after wrong passwords', 'pressylo' ),
			'wordpress.activate_plugin'   => __( 'Plugin switched on', 'pressylo' ),
			'wordpress.deactivate_plugin' => __( 'Plugin switched off', 'pressylo' ),
			'wordpress.delete_plugin'     => __( 'Plugin deleted', 'pressylo' ),
			'wordpress.update_software'   => __( 'Software updated', 'pressylo' ),
			'wordpress.switch_theme'      => __( 'Theme changed', 'pressylo' ),
			'wordpress.update_option'     => __( 'Setting of WordPress changed', 'pressylo' ),
		);
	}

	/**
	 * Writes an entry for what a hook reports.
	 *
	 * @param string      $hook   Name of the hook.
	 * @param list<mixed> $values What it gives.
	 */
	private function hear( string $hook, array $values ): void {
		if ( $this->runner->is_running() || wp_installing() ) {
			return;
		}
		try {
			/**
			 * One method for each hook.
			 *
			 * @var array<string, Closure> $methods
			 */
			$methods = array(
				'wp_after_insert_post'          => $this->on_wp_after_insert_post( ... ),
				'deleted_post'                  => $this->on_deleted_post( ... ),
				'created_term'                  => $this->on_created_term( ... ),
				'edited_term'                   => $this->on_edited_term( ... ),
				'delete_term'                   => $this->on_delete_term( ... ),
				'user_register'                 => $this->on_user_register( ... ),
				'profile_update'                => $this->on_profile_update( ... ),
				'deleted_user'                  => $this->on_deleted_user( ... ),
				'set_user_role'                 => $this->on_set_user_role( ... ),
				'wp_login'                      => $this->on_wp_login( ... ),
				'wp_logout'                     => $this->on_wp_logout( ... ),
				'after_password_reset'          => $this->on_after_password_reset( ... ),
				'pressylo_account_device_added' => $this->on_account_device_added( ... ),
				'transition_comment_status'     => $this->on_transition_comment_status( ... ),
				'activated_plugin'              => $this->on_activated_plugin( ... ),
				'deactivated_plugin'            => $this->on_deactivated_plugin( ... ),
				'deleted_plugin'                => $this->on_deleted_plugin( ... ),
				'upgrader_process_complete'     => $this->on_upgrader_process_complete( ... ),
				'switch_theme'                  => $this->on_switch_theme( ... ),
				'updated_option'                => $this->on_updated_option( ... ),
			);
			$methods[ $hook ]( ...$values );
		} catch ( Throwable $error ) {
			// WordPress and other plugins go on in any case.
			$this->errors->report( $error, $hook );
		}
	}

	/**
	 * A post was saved.
	 *
	 * @param int          $id     Its id.
	 * @param WP_Post      $post   As it is now.
	 * @param bool         $update Not needed.
	 * @param WP_Post|null $before As it was.
	 */
	private function on_wp_after_insert_post( int $id, WP_Post $post, bool $update, ?WP_Post $before ): void {
		unset( $update );
		if ( ! self::is_for_readers( $post ) || 'auto-draft' === $post->post_status || wp_is_post_autosave( $id ) ) {
			return;
		}
		$is_new  = ! $before || 'auto-draft' === $before->post_status;
		$old     = $is_new ? array() : self::describe_post( $before );
		$new     = self::describe_post( $post );
		$change  = $is_new || $before->post_content !== $post->post_content;
		$version = $change && post_type_supports( $post->post_type, 'revisions' ) ? wp_get_latest_revision_id_and_total_count( $id ) : null;
		$entry   = RecordChange::create(
			$post->post_type,
			$id,
			$post->post_title,
			$old,
			$new + ( $change && ! $is_new ? array( 'content' => 'changed' ) : array() ),
			revision_id: is_array( $version ) ? (int) $version['latest_id'] : 0
		);
		if ( ! $entry->changes ) {
			return;
		}
		$this->write(
			AuditGroup::Editorial,
			match ( true ) {
				$is_new                          => 'create_post',
				'trash' === $post->post_status   => 'trash_post',
				'trash' === $before->post_status => 'restore_post',
				default                          => 'update_post',
			},
			$entry
		);
	}

	/**
	 * A post was deleted.
	 *
	 * @param int     $id   Its id.
	 * @param WP_Post $post As it was.
	 */
	private function on_deleted_post( int $id, WP_Post $post ): void {
		if ( self::is_for_readers( $post ) && 'auto-draft' !== $post->post_status ) {
			$this->write( AuditGroup::Editorial, 'delete_post', RecordChange::create( $post->post_type, $id, $post->post_title, self::describe_post( $post ), array() ) );
		}
	}

	/**
	 * A section or topic was made.
	 *
	 * @param int    $id       Its id.
	 * @param int    $unused   Not needed.
	 * @param string $taxonomy Its kind.
	 */
	private function on_created_term( int $id, int $unused, string $taxonomy ): void {
		$this->write_term( 'create_term', $id, $unused, $taxonomy );
	}

	/**
	 * A section or topic was changed.
	 *
	 * @param int    $id       Its id.
	 * @param int    $unused   Not needed.
	 * @param string $taxonomy Its kind.
	 */
	private function on_edited_term( int $id, int $unused, string $taxonomy ): void {
		$this->write_term( 'update_term', $id, $unused, $taxonomy );
	}

	/**
	 * A section or topic was deleted.
	 *
	 * @param int     $id       Its id.
	 * @param int     $unused   Not needed.
	 * @param string  $taxonomy Its kind.
	 * @param WP_Term $term     As it was.
	 */
	private function on_delete_term( int $id, int $unused, string $taxonomy, WP_Term $term ): void {
		unset( $unused );
		if ( is_taxonomy_viewable( $taxonomy ) ) {
			$this->write( AuditGroup::Editorial, 'delete_term', RecordChange::create( $taxonomy, $id, $term->name, self::describe_term( $term ), array() ) );
		}
	}

	/**
	 * An account was made.
	 *
	 * @param int $id Its id.
	 */
	private function on_user_register( int $id ): void {
		$this->write( AuditGroup::Administration, 'create_user', RecordChange::viewed( 'user', $id, self::get_name( $id ) ) );
	}

	/**
	 * An account was changed.
	 *
	 * @param int     $id     Its id.
	 * @param WP_User $before As it was.
	 */
	private function on_profile_update( int $id, WP_User $before ): void {
		$user = get_userdata( $id );
		if ( ! $user ) {
			return;
		}
		if ( $user->user_pass !== $before->user_pass ) {
			$this->write( AuditGroup::Security, 'change_password', RecordChange::viewed( 'user', $id, $user->display_name ) );
		}
		$change = RecordChange::create( 'user', $id, $user->display_name, self::describe_user( $before ), self::describe_user( $user ) );
		if ( $change->changes ) {
			$this->write( AuditGroup::Administration, 'update_user', $change );
		}
	}

	/**
	 * An account was deleted.
	 *
	 * @param int      $id       Its id.
	 * @param int|null $new_id   Who gets the posts.
	 * @param WP_User  $user     As it was.
	 */
	private function on_deleted_user( int $id, ?int $new_id, WP_User $user ): void {
		$this->write( AuditGroup::Administration, 'delete_user', RecordChange::create( 'user', $id, $user->display_name, array(), array( 'posts_go_to' => $new_id ? self::get_name( $new_id ) : null ) ) );
	}

	/**
	 * Somebody got another role.
	 *
	 * @param int      $id        Whose.
	 * @param string   $role      The new one.
	 * @param string[] $old_roles The old ones.
	 */
	private function on_set_user_role( int $id, string $role, array $old_roles ): void {
		if ( array( $role ) !== array_values( $old_roles ) ) {
			$this->write( AuditGroup::Administration, 'change_role', RecordChange::create( 'user', $id, self::get_name( $id ), array( 'role' => $old_roles ? implode( ', ', $old_roles ) : null ), array( 'role' => '' === $role ? null : $role ) ) );
		}
	}

	/**
	 * Somebody signed in, also in the Newsroom. Readers are not written down.
	 *
	 * @param string  $login Not needed.
	 * @param WP_User $user  Who.
	 */
	private function on_wp_login( string $login, WP_User $user ): void {
		unset( $login );
		$this->write_sign_in( 'sign_in', $user );
	}

	/**
	 * Somebody signed out.
	 *
	 * @param int $id Who.
	 */
	private function on_wp_logout( int $id ): void {
		$user = get_userdata( $id );
		if ( $user ) {
			$this->write_sign_in( 'sign_out', $user );
		}
	}

	/**
	 * Somebody has forgotten the password and chosen another one.
	 *
	 * @param WP_User $user Who.
	 */
	private function on_after_password_reset( WP_User $user ): void {
		$this->write_sign_in( 'reset_password', $user );
	}

	/**
	 * Somebody signed in on a device that we have not seen yet.
	 *
	 * @param array<string, mixed> $payload "user_id".
	 */
	private function on_account_device_added( array $payload ): void {
		$user = get_userdata( (int) $payload['user_id'] );
		if ( $user ) {
			$this->write_sign_in( 'use_new_device', $user );
		}
	}

	/**
	 * Somebody decided about a comment. What a program decides by itself is not written down, and never who wrote it.
	 *
	 * @param string     $after   New state.
	 * @param string     $before  Old state.
	 * @param WP_Comment $comment The comment.
	 */
	private function on_transition_comment_status( string $after, string $before, WP_Comment $comment ): void {
		if ( $after !== $before && current_user_can( 'moderate_comments' ) ) {
			$this->write( AuditGroup::Editorial, 'decide_comment', RecordChange::create( 'comment', (int) $comment->comment_ID, __( 'A comment', 'pressylo' ), array( 'state' => $before ), array( 'state' => $after ) ) );
		}
	}

	/**
	 * A plugin was switched on.
	 *
	 * @param string $plugin Its file.
	 */
	private function on_activated_plugin( string $plugin ): void {
		$this->write( AuditGroup::Administration, 'activate_plugin', RecordChange::viewed( 'plugin', 0, $plugin ) );
	}

	/**
	 * A plugin was switched off.
	 *
	 * @param string $plugin Its file.
	 */
	private function on_deactivated_plugin( string $plugin ): void {
		$this->write( AuditGroup::Administration, 'deactivate_plugin', RecordChange::viewed( 'plugin', 0, $plugin ) );
	}

	/**
	 * A plugin was deleted.
	 *
	 * @param string $plugin     Its file.
	 * @param bool   $is_deleted Whether it worked.
	 */
	private function on_deleted_plugin( string $plugin, bool $is_deleted ): void {
		if ( $is_deleted ) {
			$this->write( AuditGroup::Administration, 'delete_plugin', RecordChange::viewed( 'plugin', 0, $plugin ) );
		}
	}

	/**
	 * WordPress, plugins or themes were updated.
	 *
	 * @param object               $upgrader Not needed.
	 * @param array<string, mixed> $details  What was updated.
	 */
	private function on_upgrader_process_complete( object $upgrader, array $details ): void {
		unset( $upgrader );
		if ( ! in_array( $details['type'] ?? '', array( 'plugin', 'theme', 'core' ), true ) ) {
			return;
		}
		$names = $details['plugins'] ?? $details['themes'] ?? $details['plugin'] ?? $details['theme'] ?? array();
		$this->write( AuditGroup::Administration, 'update_software', RecordChange::viewed( (string) $details['type'], 0, implode( ', ', (array) $names ) ) );
	}

	/**
	 * Another theme is used.
	 *
	 * @param string   $name   Not needed.
	 * @param WP_Theme $after  The new one.
	 * @param WP_Theme $before The old one.
	 */
	private function on_switch_theme( string $name, WP_Theme $after, WP_Theme $before ): void {
		$this->write( AuditGroup::Administration, 'switch_theme', RecordChange::create( 'theme', 0, $name, array( 'theme' => $before->get_stylesheet() ), array( 'theme' => $after->get_stylesheet() ) ) );
	}

	/**
	 * A setting of WordPress was changed.
	 *
	 * @param string $option Its name.
	 * @param mixed  $before Old value.
	 * @param mixed  $after  New value.
	 */
	private function on_updated_option( string $option, mixed $before, mixed $after ): void {
		if ( in_array( $option, self::OPTIONS, true ) ) {
			$this->write( AuditGroup::Administration, 'update_option', RecordChange::create( 'option', 0, $option, array( $option => $before ), array( $option => $after ) ) );
		}
	}

	/**
	 * Writes about a section or topic.
	 *
	 * @param string $action   What was done.
	 * @param int    $id       Its id.
	 * @param int    $unused   Not needed.
	 * @param string $taxonomy Its kind.
	 */
	private function write_term( string $action, int $id, int $unused, string $taxonomy ): void {
		unset( $unused );
		$term = get_term( $id, $taxonomy );
		if ( $term instanceof WP_Term && is_taxonomy_viewable( $taxonomy ) ) {
			$this->write( AuditGroup::Editorial, $action, RecordChange::create( $taxonomy, $id, $term->name, array(), self::describe_term( $term ) ) );
		}
	}

	/**
	 * Writes that somebody came or went.
	 *
	 * @param string  $action What was done.
	 * @param WP_User $user   Who.
	 */
	private function write_sign_in( string $action, WP_User $user ): void {
		if ( user_can( $user, 'edit_posts' ) || user_can( $user, 'pressylo_access_newsroom' ) ) { // phpcs:ignore WordPress.WP.Capabilities.Unknown -- One of our permissions.
			$this->write( AuditGroup::Security, $action, RecordChange::viewed( 'user', $user->ID, $user->display_name ), Actor::for_user( $user->ID, Surface::WordPressAdmin, is_present: true ) );
		}
	}

	/**
	 * Adds one entry.
	 *
	 * @param AuditGroup   $group  Kind of change.
	 * @param string       $action What was done.
	 * @param RecordChange $change The change.
	 * @param Actor|null   $actor  Who, when it is not the current user.
	 */
	private function write( AuditGroup $group, string $action, RecordChange $change, ?Actor $actor = null ): void {
		$actor ??= self::find_actor();
		$this->database->run_transaction( fn() => $this->audit_log->add_entries( $actor, $group, "wordpress.{$action}", array( $change ) ) ); // phpcs:ignore WordPress.WP.CapitalPDangit.MisspelledInText -- Name of an action.
	}

	/**
	 * Who is doing it now, and through which door.
	 */
	private static function find_actor(): Actor {
		if ( ! is_user_logged_in() ) {
			return Actor::for_system();
		}
		$is_program = defined( 'REST_REQUEST' ) && REST_REQUEST && true !== ( $GLOBALS['wp_rest_auth_cookie'] ?? null );
		return Actor::from_request( $is_program ? Surface::Api : Surface::WordPressAdmin );
	}

	/**
	 * Whether readers can see this kind of post.
	 *
	 * @param WP_Post $post A post.
	 */
	private static function is_for_readers( WP_Post $post ): bool {
		return 'revision' !== $post->post_type && is_post_type_viewable( $post->post_type );
	}

	/**
	 * What is kept about a post. Its text is in its versions.
	 *
	 * @param WP_Post $post A post.
	 * @return array<string, mixed>
	 */
	private static function describe_post( WP_Post $post ): array {
		return array(
			'title'     => $post->post_title,
			'status'    => $post->post_status,
			'slug'      => $post->post_name,
			'author_id' => (int) $post->post_author,
			'date'      => $post->post_date,
		);
	}

	/**
	 * What is kept about a section or topic.
	 *
	 * @param WP_Term $term A term.
	 * @return array<string, mixed>
	 */
	private static function describe_term( WP_Term $term ): array {
		return array(
			'name'      => $term->name,
			'slug'      => $term->slug,
			'parent_id' => $term->parent,
		);
	}

	/**
	 * What is kept about an account.
	 *
	 * @param WP_User $user A user.
	 * @return array<string, mixed>
	 */
	private static function describe_user( WP_User $user ): array {
		return array(
			'display_name' => $user->display_name,
			'email'        => $user->user_email,
			'website'      => $user->user_url,
		);
	}

	/**
	 * Name of an account.
	 *
	 * @param int $id Its id.
	 */
	private static function get_name( int $id ): string {
		return (string) ( get_userdata( $id )->display_name ?? '' );
	}
}
