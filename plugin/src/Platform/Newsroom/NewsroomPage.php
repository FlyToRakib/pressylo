<?php
/**
 * The page on which the whole app runs.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Newsroom;

use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Auth\UserSessionRepository;
use Pressylo\Platform\Brand\AccentPalette;
use Pressylo\Platform\Brand\Brand;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Answers before the theme starts, and prints only our own files. So no theme
 * and no other plugin can change what is on it.
 */
final class NewsroomPage {

	private const SIGN_IN_PATH = 'login';

	/**
	 * Secret of this one page. Only scripts that carry it are allowed to run.
	 *
	 * @var string
	 */
	private string $script_key = '';

	/**
	 * What is needed.
	 *
	 * @param NewsroomAddress       $address  Where the Newsroom is.
	 * @param NewsroomStart         $start    What the app knows from the first moment.
	 * @param NewsroomFiles         $files    Small files that are made here.
	 * @param NewsroomAssets        $assets   Built files.
	 * @param Brand                 $brand    Name and color.
	 * @param UserSessionRepository $sessions Tells who was away too long.
	 * @param Policy                $policy   Who may open the Newsroom.
	 * @param BlockEditor           $editor   For the page of an article.
	 */
	public function __construct(
		private readonly NewsroomAddress $address,
		private readonly NewsroomStart $start,
		private readonly NewsroomFiles $files,
		private readonly NewsroomAssets $assets,
		private readonly Brand $brand,
		private readonly UserSessionRepository $sessions,
		private readonly Policy $policy,
		private readonly BlockEditor $editor,
	) {
	}

	/**
	 * Shows the Newsroom, or one of its files. Nothing of the theme runs.
	 *
	 * @param array{base: string, path: string} $request What is wanted, from NewsroomAddress.
	 */
	public function answer( array $request ): never {
		self::forbid_caching();
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- An action of LiteSpeed Cache. It must not change our page, whose rules allow only our own scripts.
		do_action( 'litespeed_disable_all', 'pressylo: newsroom' );
		if ( $request['base'] !== $this->address->get_base() ) {
			$this->redirect( $request['path'] );
		}
		if ( $this->files->send( $request['path'] ) ) {
			exit;
		}
		$is_sign_in = 1 === preg_match( '~^login(/|$)~', $request['path'] );
		$is_active  = is_user_logged_in();
		if ( $is_active && ! $this->sessions->check_idle_time() ) {
			$this->redirect( self::SIGN_IN_PATH . '/session-expired', $request['path'] );
		}
		if ( ! $is_sign_in && ! $is_active ) {
			$this->redirect( self::SIGN_IN_PATH, $request['path'] );
		}
		if ( self::SIGN_IN_PATH === $request['path'] && $is_active ) {
			$this->redirect( $this->read_return_path() );
		}
		self::choose_language( $is_active );
		if ( ! $is_sign_in && ! $this->policy->can( Actor::from_request( Surface::Newsroom ), 'access_newsroom' ) ) {
			$this->refuse();
		}
		$this->script_key = wp_generate_password( 32, false );
		$article          = $is_sign_in ? null : $this->editor->find_post( $request['path'] );
		$this->send_headers( null !== $article );
		$this->render( $is_sign_in, $request['path'], $article );
		exit;
	}

	/**
	 * Tells every cache on the way that this page belongs to one person.
	 */
	public static function forbid_caching(): void {
		// The names are read by the caching plugins, so they cannot begin with our own name.
		foreach ( array( 'DONOTCACHEPAGE', 'DONOTCACHEOBJECT', 'DONOTMINIFY', 'DONOTROCKETOPTIMIZE' ) as $name ) {
			if ( ! defined( $name ) ) {
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.VariableConstantNameFound
				define( $name, true );
			}
		}
		nocache_headers();
		header( 'Cache-Control: no-store, private' );
		header( 'CDN-Cache-Control: no-store' );
		header( 'Surrogate-Control: no-store' );
		header( 'X-LiteSpeed-Cache-Control: no-cache' );
	}

	/**
	 * Tells a reader that the Newsroom is for the staff.
	 */
	private function refuse(): never {
		wp_die(
			esc_html__( 'The Newsroom is only for people who work for this newspaper. If you do, ask an administrator to give you a role.', 'pressylo' ),
			esc_html( $this->brand->get_name() ),
			array(
				'response'  => 403,
				'link_url'  => esc_url( home_url( '/' ) ),
				'link_text' => esc_html__( 'To the website', 'pressylo' ),
			)
		);
	}

	/**
	 * Page to open after signing in.
	 */
	private function read_return_path(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only an address inside the Newsroom.
		$path = isset( $_GET['return'] ) && is_string( $_GET['return'] ) ? sanitize_text_field( wp_unslash( $_GET['return'] ) ) : '';
		return 1 === preg_match( '~^[A-Za-z0-9_-]+(/[A-Za-z0-9_-]+)*$~D', $path ) && ! str_starts_with( $path, self::SIGN_IN_PATH ) ? $path : '';
	}

	/**
	 * Sends the browser to another page of the Newsroom.
	 *
	 * @param string $path        The page.
	 * @param string $return_path Page to come back to.
	 */
	private function redirect( string $path, string $return_path = '' ): never {
		$url = $this->address->get_url( $path );
		if ( '' !== $return_path && ! str_starts_with( $return_path, self::SIGN_IN_PATH ) ) {
			$url = add_query_arg( 'return', rawurlencode( $return_path ), $url );
		}
		wp_safe_redirect( $url, 302, 'Pressylo' );
		exit;
	}

	/**
	 * Uses the language of the person. Visitors can choose one with a link.
	 *
	 * @param bool $is_active Whether somebody is signed in.
	 */
	private static function choose_language( bool $is_active ): void {
		if ( $is_active ) {
			switch_to_user_locale( get_current_user_id() );
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only the language of the page.
		$language = isset( $_GET['language'] ) && is_string( $_GET['language'] ) ? sanitize_text_field( wp_unslash( $_GET['language'] ) ) : '';
		if ( 'en_US' === $language || in_array( $language, get_available_languages(), true ) ) {
			switch_to_locale( $language );
		}
	}

	/**
	 * Rules for the browser: nothing from elsewhere may run on this page, and no
	 * other website may show it inside its own.
	 *
	 * @param bool $has_editor Whether an article is written on this page.
	 */
	private function send_headers( bool $has_editor ): void {
		$own = implode( ' ', array( "'self'", ...$this->assets->get_origins() ) );
		// The editor writes the text inside a frame of its own.
		$frames = $has_editor ? "'self'" : "'none'";
		$hashes = $has_editor ? ' ' . implode( ' ', BlockEditor::get_script_hashes() ) : '';
		$policy = array(
			"default-src 'none'",
			"script-src 'nonce-{$this->script_key}' 'strict-dynamic'{$hashes}",
			// The libraries place menus and dialogs with inline styles.
			"style-src {$own} 'unsafe-inline'",
			"img-src {$own} data: blob:",
			"font-src {$own}",
			"connect-src 'self'",
			"media-src {$own} blob:",
			"manifest-src 'self'",
			"worker-src 'self'",
			"frame-src 'self' blob:",
			"form-action 'self'",
			"base-uri {$frames}",
			"frame-ancestors {$frames}",
		);
		status_header( 200 );
		header( 'Content-Type: text/html; charset=utf-8' );
		header( 'Content-Security-Policy: ' . implode( '; ', $policy ) );
		header( 'X-Frame-Options: ' . ( $has_editor ? 'SAMEORIGIN' : 'DENY' ) );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'X-Robots-Tag: noindex, nofollow' );
		// Links with a secret must not be told to anybody.
		header( 'Referrer-Policy: same-origin' );
		header( 'Cross-Origin-Opener-Policy: same-origin' );
		header( 'Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), publickey-credentials-get=(self), publickey-credentials-create=(self)' );
	}

	/**
	 * Prints the page.
	 *
	 * @param bool         $is_sign_in Whether it is one of the pages before signing in.
	 * @param string       $path       The page.
	 * @param WP_Post|null $article    The article that is written there.
	 */
	private function render( bool $is_sign_in, string $path, ?WP_Post $article ): void {
		$color = $this->brand->get_accent_color();
		$dark  = $this->brand->read()['accent_color_dark'];
		$css   = Brand::STANDARD_COLOR === $color && '' === $dark ? '' : AccentPalette::write_css( $color, $dark );
		$this->assets->prepare( $is_sign_in ? 'sign-in' : 'app', $this->script_key, $css, $article ? BlockEditor::FILES : array() );
		$page = array(
			'name'         => $this->brand->get_name(),
			'color_mode'   => $is_sign_in ? 'system' : UserPreferences::get( get_current_user_id() )['color_mode'],
			'manifest_url' => NewsroomAddress::has_nice_addresses() ? $this->address->get_url( NewsroomFiles::MANIFEST ) : '',
			'icon_url'     => $this->files->find_icon( 192 ),
			'start'        => $is_sign_in ? $this->start->describe_sign_in( $this->read_return_path() ) : $this->start->describe_app() + array(
				'page_path' => $path,
				'editor'    => $article ? $this->editor->get_settings( $article ) : null,
			),
			'assets'       => $this->assets,
		);
		require dirname( PRESSYLO_FILE ) . '/templates/newsroom.php';
	}
}
