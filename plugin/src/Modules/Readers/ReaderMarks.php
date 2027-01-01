<?php
/**
 * Buttons and marks for readers on all pages.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Readers;

use Pressylo\Platform\Newsroom\NewsroomPage;
use Pressylo\Platform\Rest\ActionRoutes;
use Pressylo\Theme\PublicPages;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The page is the same for everybody, so a cache can keep it. A cookie without
 * personal content tells the script that somebody is signed in. It then asks
 * once what is saved and followed.
 */
final class ReaderMarks {

	private const COOKIE        = 'pressylo_reader';
	private const REQUEST       = 'pressylo_reader_marks';
	private const MOST_ARTICLES = 50;

	/**
	 * What is needed.
	 *
	 * @param ReaderShelf    $shelf    What readers save and follow.
	 * @param PublicPages    $pages    Addresses.
	 * @param ReaderMessages $messages What readers are told.
	 */
	public function __construct(
		private readonly ReaderShelf $shelf,
		private readonly PublicPages $pages,
		private readonly ReaderMessages $messages,
	) {
	}

	/**
	 * Connects it with WordPress and the theme.
	 */
	public function start(): void {
		// In the head, so nothing moves when it arrives.
		add_action( 'wp_enqueue_scripts', static fn() => wp_enqueue_style( self::REQUEST, plugins_url( 'assets/reader.css', PRESSYLO_FILE ), array(), PRESSYLO_VERSION ) );
		add_action( 'pressylo_reader_menu', $this->print_menu( ... ) );
		add_action( 'pressylo_article_tools', fn( mixed $article ) => $this->print_save_button( $article instanceof WP_Post ? $article->ID : (int) $article ) );
		add_action( 'pressylo_follow_button', fn( mixed $type, mixed $id ) => $this->print_follow_button( (string) $type, (int) $id ), 10, 2 );
		add_action( 'wp_ajax_' . self::REQUEST, $this->answer( ... ) );
		add_action( 'wp_ajax_nopriv_' . self::REQUEST, self::forget( ... ) );
		add_action( 'set_logged_in_cookie', static fn( string $cookie, int $expire ) => self::set_cookie( '1', $expire ), 10, 2 ); // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Only the time is needed.
		add_action( 'clear_auth_cookie', static fn() => self::set_cookie( '', 1 ) );
	}

	/**
	 * Remembers in the browser that somebody is signed in.
	 *
	 * @param string $value  "1", or empty to delete it.
	 * @param int    $expire When it ends. 0 with the browser.
	 */
	private static function set_cookie( string $value, int $expire ): void {
		if ( headers_sent() ) {
			return;
		}
		// phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.cookies_setcookie, WordPress.PHP.NoSilencedErrors -- The script must read it, and it holds nothing personal.
		setcookie(
			self::COOKIE,
			$value,
			array(
				'expires'  => $expire,
				'path'     => defined( 'COOKIEPATH' ) && '' !== constant( 'COOKIEPATH' ) ? constant( 'COOKIEPATH' ) : '/',
				'domain'   => (string) COOKIE_DOMAIN,
				'secure'   => is_ssl(),
				'httponly' => false,
				'samesite' => 'Lax',
			)
		);
	}

	/**
	 * Prints the link to the account.
	 */
	private function print_menu(): void {
		?>
		<a class="pressylo-reader-menu" href="<?php echo esc_url( $this->pages->get_url( ReadersPage::KEY ) ); ?>">
			<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-6 8-6s8 2 8 6"/></svg>
			<span class="screen-reader-text"><?php esc_html_e( 'Your account', 'pressylo' ); ?></span>
			<span class="pressylo-reader-count" hidden data-pressylo-new="<?php esc_attr_e( 'New messages:', 'pressylo' ); ?>"></span>
		</a>
		<?php
		$this->enqueue();
	}

	/**
	 * Prints "Save" as an icon. It is filled when the article is saved.
	 *
	 * @param int $article_id The article.
	 */
	private function print_save_button( int $article_id ): void {
		if ( $article_id > 0 ) {
			printf(
				'<a class="pressylo-mark pressylo-save" href="%1$s" rel="nofollow" title="%4$s" data-pressylo-mark="save" data-id="%2$d" data-on="%3$s"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6.5 4h11v16L12 15.8 6.5 20z"/></svg><span class="screen-reader-text">%4$s</span></a>',
				esc_url( $this->pages->get_url( ReadersPage::KEY ) ),
				absint( $article_id ),
				esc_attr__( 'Saved', 'pressylo' ),
				esc_html__( 'Save', 'pressylo' )
			);
			$this->enqueue();
		}
	}

	/**
	 * Prints "Follow".
	 *
	 * @param string $type "section", "topic" or "author".
	 * @param int    $id   Its number.
	 */
	private function print_follow_button( string $type, int $id ): void {
		if ( $id > 0 && in_array( $type, ReaderFollowRepository::TYPES, true ) ) {
			$this->print_button( $type, $id, __( 'Follow', 'pressylo' ), __( 'Following', 'pressylo' ) );
		}
	}

	/**
	 * Prints one button. Without a script it leads to the account.
	 *
	 * @param string $kind What is followed.
	 * @param int    $id   Its number.
	 * @param string $off  Words before.
	 * @param string $on   Words afterwards.
	 */
	private function print_button( string $kind, int $id, string $off, string $on ): void {
		printf(
			'<a class="pressylo-mark" href="%1$s" rel="nofollow" data-pressylo-mark="%2$s" data-id="%3$d" data-on="%4$s">%5$s</a>',
			esc_url( $this->pages->get_url( ReadersPage::KEY ) ),
			esc_attr( $kind ),
			absint( $id ),
			esc_attr( $on ),
			esc_html( $off )
		);
		$this->enqueue();
	}

	/**
	 * Loads the script.
	 */
	public function enqueue(): void {
		if ( wp_script_is( self::REQUEST ) ) {
			return;
		}
		wp_enqueue_script(
			self::REQUEST,
			plugins_url( 'assets/reader.js', PRESSYLO_FILE ),
			array(),
			PRESSYLO_VERSION,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
		$data = array(
			'cookie'  => self::COOKIE,
			'marks'   => add_query_arg( 'action', self::REQUEST, admin_url( 'admin-ajax.php' ) ),
			'actions' => rest_url( ActionRoutes::REST_NAMESPACE . '/readers/' ),
			'failed'  => __( 'This did not work. Please try again.', 'pressylo' ),
			// Only for the history on the device of the reader. Nothing of it comes back.
			'article' => is_singular( 'post' ) ? array(
				'url'   => (string) get_permalink( get_queried_object_id() ),
				'title' => wp_specialchars_decode( get_the_title( get_queried_object_id() ), ENT_QUOTES ),
			) : null,
		);
		wp_add_inline_script( self::REQUEST, 'window.pressyloReader=' . wp_json_encode( $data, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES ) . ';', 'before' );
	}

	/**
	 * The session has ended without this browser, for example with the account.
	 * It then stops asking.
	 */
	private static function forget(): never {
		self::set_cookie( '', 1 );
		NewsroomPage::forbid_caching();
		wp_send_json( array( 'nonce' => '' ) );
	}

	/**
	 * Tells the script about the person who is signed in. WordPress has checked
	 * the cookie. Another website cannot read the answer.
	 */
	private function answer(): never {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only reads, and it is what gives the nonce.
		$wanted = isset( $_GET['articles'] ) && is_string( $_GET['articles'] ) ? wp_parse_id_list( sanitize_text_field( wp_unslash( $_GET['articles'] ) ) ) : array();
		NewsroomPage::forbid_caching();
		wp_send_json( array( 'nonce' => wp_create_nonce( 'wp_rest' ) ) + array( 'new_count' => $this->messages->count_new( get_current_user_id() ) ) + $this->shelf->describe_marks( get_current_user_id(), array_values( array_slice( $wanted, 0, self::MOST_ARTICLES ) ) ) );
	}
}
