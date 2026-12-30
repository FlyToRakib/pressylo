<?php
/**
 * The second step on wp-login.php.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Auth;

use Pressylo\Core\Container;
use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Accounts\AccountStatus;
use Pressylo\Platform\Actions\ActionException;
use WP_Error;
use WP_REST_Request;
use WP_User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The page of WordPress keeps working, and it is no way around the second
 * step: after the right password it asks for the code.
 */
final class WordPressSignIn {

	/**
	 * Name of the error and of the page that asks for the code.
	 */
	public const SECOND_STEP = 'pressylo_second_step';

	private const COOKIE = 'pressylo_sign_in';

	/**
	 * What is needed.
	 *
	 * @param SignIn                $sign_in      Lets people in.
	 * @param UserSessionRepository $sessions     Idle time.
	 * @param TwoFactorRequirement  $second_step  Who needs a second step.
	 * @param PasswordRules         $rules        Good enough passwords.
	 * @param Policy                $policy       Who belongs to the Newsroom.
	 */
	public function __construct(
		private readonly SignIn $sign_in,
		private readonly UserSessionRepository $sessions,
		private readonly TwoFactorRequirement $second_step,
		private readonly PasswordRules $rules,
		private readonly Policy $policy,
	) {
	}

	/**
	 * Connects it.
	 *
	 * @param Container $container Services.
	 */
	public static function register( Container $container ): void {
		add_filter( 'attach_session_information', static fn( array $information ): array => $container->get( UserSessionRepository::class )->describe_new( $information ) );
		add_action( 'set_logged_in_cookie', static fn( string $cookie, int $expire, int $expiration, int $user_id ) => KnownDevices::remember( $user_id ), 10, 4 );
		add_filter( 'authenticate', static fn( mixed $user, mixed $username ): mixed => $container->get( self::class )->check( $user, (string) $username ), 100, 2 );
		add_action( 'application_password_did_authenticate', static fn( WP_User $user ) => $container->get( SignIn::class )->remember_program( $user->ID ) );
		// A link for a new address that was asked for with the old password.
		add_action( 'wp_set_password', static fn( string $password, int $user_id ) => $container->get( AccessTokenRepository::class )->delete( TokenPurpose::EmailChange, 'user', $user_id ), 10, 2 );
		add_action(
			'profile_update',
			static function ( int $user_id, WP_User $before ) use ( $container ): void {
				$user = get_userdata( $user_id );
				if ( $user && $user->user_pass !== $before->user_pass ) {
					$container->get( AccessTokenRepository::class )->delete( TokenPurpose::EmailChange, 'user', $user_id );
				}
			},
			10,
			2
		);
		add_action( 'login_form_' . self::SECOND_STEP, static fn() => $container->get( self::class )->show_page() );
		add_filter( 'wp_is_application_passwords_available_for_user', static fn( bool $is_available, WP_User $user ): bool => $is_available && $container->get( self::class )->may_use_programs( $user ), 10, 2 );
		add_filter( 'allow_password_reset', static fn( mixed $is_allowed, int $user_id ): mixed => AccountStatus::Suspended === AccountStatus::get( $user_id ) ? false : $is_allowed, 10, 2 );
		add_action( 'validate_password_reset', static fn( WP_Error $errors, mixed $user ) => $container->get( self::class )->check_password( $errors, $user ), 10, 2 );
		add_action( 'user_profile_update_errors', static fn( WP_Error $errors, bool $is_update, object $user ) => $container->get( self::class )->check_password( $errors, $user ), 10, 3 );
		add_action( 'admin_init', static fn() => $container->get( self::class )->end_idle_session() );
		add_filter( 'rest_request_before_callbacks', static fn( mixed $answer, array $handler, WP_REST_Request $request ): mixed => $container->get( self::class )->check_request( $answer, $request ), 10, 3 );
	}

	/**
	 * Looks at each sign-in outside of the Newsroom.
	 *
	 * @param mixed  $user     What WordPress has found so far.
	 * @param string $username What was typed.
	 */
	private function check( mixed $user, string $username ): mixed {
		if ( null !== $user && ! $user instanceof WP_User && ! $user instanceof WP_Error ) {
			return $user;
		}
		$result = $this->sign_in->check_wordpress_sign_in( $user, $username );
		if ( $user instanceof WP_User && $result instanceof WP_Error && self::SECOND_STEP === $result->get_error_code() && 'wp-login.php' === ( $GLOBALS['pagenow'] ?? '' ) && isset( $_POST['log'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WordPress's own form has none. The password was checked.
			$this->ask_for_code( $user );
		}
		return $result;
	}

	/**
	 * Goes on to the page that asks for the code. A cookie that ends with the
	 * browser remembers who has given the right password.
	 *
	 * @param WP_User $user Who.
	 */
	private function ask_for_code( WP_User $user ): never {
		// phpcs:disable WordPress.Security.NonceVerification -- WordPress's own form has none. The password was checked.
		self::save_token( $this->sign_in->create_waiting_token( $user, ! empty( $_POST['rememberme'] ) ) );
		$target = isset( $_REQUEST['redirect_to'] ) ? sanitize_url( wp_unslash( $_REQUEST['redirect_to'] ) ) : '';
		wp_safe_redirect( self::get_page_address( $target, isset( $_REQUEST['interim-login'] ) ) );
		// phpcs:enable
		exit;
	}

	/**
	 * Shows the page and reads its answer.
	 *
	 * @throws ActionException Never leaves this function: it becomes a message.
	 */
	private function show_page(): void {
		$token   = isset( $_COOKIE[ self::COOKIE ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ self::COOKIE ] ) ) : '';
		$errors  = new WP_Error();
		$notice  = '';
		$methods = array();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only where to go afterwards. It is checked before it is used.
		$target     = isset( $_REQUEST['redirect_to'] ) ? sanitize_url( wp_unslash( $_REQUEST['redirect_to'] ) ) : '';
		$is_interim = isset( $_REQUEST['interim-login'] );
		// phpcs:enable
		try {
			$methods = $this->sign_in->get_waiting_methods( $token );
			if ( isset( $_POST['pressylo_code'], $_POST['pressylo_method'] ) || isset( $_POST['pressylo_send_code'] ) ) {
				if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), self::SECOND_STEP ) ) {
					throw new ActionException( 'form_too_old', esc_html__( 'Please try again.', 'pressylo' ), 403 );
				}
				if ( isset( $_POST['pressylo_send_code'] ) ) {
					$this->sign_in->send_code( $token );
					$notice = __( 'We have sent you a code by email. It works for ten minutes.', 'pressylo' );
				} else {
					$type = TwoFactorMethodType::tryFrom( sanitize_key( wp_unslash( $_POST['pressylo_method'] ) ) ) ?? throw ActionException::wrong_code();
					$this->sign_in->with_second_step( $token, $type, sanitize_text_field( wp_unslash( $_POST['pressylo_code'] ) ) );
					self::save_token( '' );
					$this->leave( $target, $is_interim );
				}
			}
		} catch ( ActionException $error ) {
			if ( in_array( $error->error_code, array( 'sign_in_expired', 'sign_in_failed' ), true ) ) {
				self::save_token( '' );
				wp_safe_redirect( wp_login_url( $target ) );
				exit;
			}
			$errors->add( $error->error_code, esc_html( wp_specialchars_decode( $error->getMessage(), ENT_QUOTES ) ) );
		}
		$this->render( $methods, $errors, $notice, $target, $is_interim );
		exit;
	}

	/**
	 * Goes to where the person wanted.
	 *
	 * @param string $target     Address, or empty.
	 * @param bool   $is_interim Whether the page is a small window over wp-admin.
	 */
	private function leave( string $target, bool $is_interim ): never {
		if ( $is_interim ) {
			$GLOBALS['interim_login'] = 'success'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- WordPress closes its small window with it.
			login_header( '', '<p class="message">' . esc_html__( 'You are signed in.', 'pressylo' ) . '</p>' );
			echo '</div></body></html>';
			exit;
		}
		wp_safe_redirect( '' === $target ? admin_url() : $target );
		exit;
	}

	/**
	 * Prints the page in the look of WordPress.
	 *
	 * @param list<string> $methods    Second steps of the person.
	 * @param WP_Error     $errors     What went wrong.
	 * @param string       $notice     What went well.
	 * @param string       $target     Where to go afterwards.
	 * @param bool         $is_interim Whether the page is a small window over wp-admin.
	 */
	private function render( array $methods, WP_Error $errors, string $notice, string $target, bool $is_interim ): void {
		$labels = array_intersect_key(
			array(
				TwoFactorMethodType::AuthenticatorApp->value => __( 'Code of my authenticator app', 'pressylo' ),
				TwoFactorMethodType::EmailCode->value    => __( 'Code from the email', 'pressylo' ),
				TwoFactorMethodType::RecoveryCode->value => __( 'Recovery code', 'pressylo' ),
			),
			array_flip( $methods )
		);
		if ( ! $labels ) {
			$notice = __( 'This account uses a passkey. Please sign in at the Newsroom.', 'pressylo' );
		}
		login_header( __( 'Second step', 'pressylo' ), '' === $notice ? '' : '<p class="message">' . esc_html( $notice ) . '</p>', $errors );
		?>
		<form method="post" action="<?php echo esc_url( self::get_page_address( $target, $is_interim ) ); ?>">
			<?php wp_nonce_field( self::SECOND_STEP ); ?>
			<?php if ( $labels ) : ?>
				<p>
					<label for="pressylo_method"><?php esc_html_e( 'How do you confirm?', 'pressylo' ); ?></label>
					<select name="pressylo_method" id="pressylo_method" class="input">
						<?php foreach ( $labels as $method => $label ) : ?>
							<option value="<?php echo esc_attr( $method ); ?>"<?php selected( '' !== $notice && TwoFactorMethodType::EmailCode->value === $method ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
				<p>
					<label for="pressylo_code"><?php esc_html_e( 'Code', 'pressylo' ); ?></label>
					<input type="text" name="pressylo_code" id="pressylo_code" class="input" size="20" maxlength="20" autocomplete="one-time-code" inputmode="text" autofocus>
				</p>
				<p class="submit">
					<input type="submit" class="button button-primary button-large" value="<?php esc_attr_e( 'Confirm', 'pressylo' ); ?>">
				</p>
				<?php if ( isset( $labels[ TwoFactorMethodType::EmailCode->value ] ) ) : ?>
					<p>
						<button type="submit" name="pressylo_send_code" value="1" class="button-link"><?php esc_html_e( 'Send me a code by email', 'pressylo' ); ?></button>
					</p>
				<?php endif; ?>
			<?php endif; ?>
		</form>
		<?php
		login_footer( 'pressylo_code' );
	}

	/**
	 * Address of the page.
	 *
	 * @param string $target     Where to go afterwards.
	 * @param bool   $is_interim Whether the page is a small window over wp-admin.
	 */
	private static function get_page_address( string $target, bool $is_interim ): string {
		$fields = array( 'action' => self::SECOND_STEP ) + ( '' === $target ? array() : array( 'redirect_to' => rawurlencode( $target ) ) ) + ( $is_interim ? array( 'interim-login' => '1' ) : array() );
		return add_query_arg( $fields, site_url( 'wp-login.php', 'login' ) );
	}

	/**
	 * Remembers in the browser who has given the right password.
	 *
	 * @param string $token Random text, or empty to forget it.
	 */
	private static function save_token( string $token ): void {
		setcookie(
			self::COOKIE,
			$token,
			array(
				'expires'  => '' === $token ? time() - YEAR_IN_SECONDS : 0,
				'path'     => SITECOOKIEPATH,
				'domain'   => (string) COOKIE_DOMAIN,
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Strict',
			)
		);
	}

	/**
	 * Whether somebody may use WordPress's passwords for programs. Not a
	 * suspended account, and nobody whose second step is still missing.
	 *
	 * @param WP_User $user Who.
	 */
	private function may_use_programs( WP_User $user ): bool {
		return Policy::is_administrator( $user ) ? ! $this->second_step->is_setup_missing( $user ) : AccountStatus::Active === AccountStatus::get( $user->ID ) && ! $this->second_step->is_setup_missing( $user );
	}

	/**
	 * Refuses a weak new password of the staff and of readers.
	 *
	 * @param WP_Error $errors Where problems are reported.
	 * @param mixed    $user   The person. While a profile is saved, only its new values.
	 */
	private function check_password( WP_Error $errors, mixed $user ): void {
		$account  = is_object( $user ) && isset( $user->ID ) ? get_userdata( (int) $user->ID ) : false;
		$password = ! $user instanceof WP_User && is_object( $user ) ? ( $user->user_pass ?? '' ) : ( isset( $_POST['pass1'] ) ? wp_unslash( $_POST['pass1'] ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- WordPress has checked the link. A password must not be changed.
		if ( ! $account || ! is_string( $password ) || '' === $password || ! $this->policy->may_enter( $account ) ) {
			return;
		}
		$problem = $this->rules->find_problem( $password, $account );
		if ( '' !== $problem ) {
			$errors->add( 'pressylo_weak_password', esc_html( $problem ) );
		}
	}

	/**
	 * Ends a session in wp-admin that was idle for too long.
	 */
	private function end_idle_session(): void {
		if ( is_user_logged_in() && ! wp_doing_ajax() && ! $this->sessions->check_idle_time() ) {
			auth_redirect();
		}
	}

	/**
	 * Ends a session that was idle for too long, before our API answers.
	 *
	 * @param mixed                                 $answer  Answer so far.
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 */
	private function check_request( mixed $answer, WP_REST_Request $request ): mixed {
		if ( $answer instanceof WP_Error || ! str_starts_with( $request->get_route(), '/pressylo/' ) || ! is_user_logged_in() || $this->sessions->check_idle_time() ) {
			return $answer;
		}
		return new WP_Error( 'sign_in_required', __( 'You were away for a long time. Please sign in again.', 'pressylo' ), array( 'status' => 401 ) );
	}
}
