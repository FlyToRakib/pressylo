<?php
/**
 * The page of a reader.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Readers;

use Pressylo\Core\Installation;
use Pressylo\Modules\Articles\Articles;
use Pressylo\Platform\Forms\PublicForms;
use Pressylo\Platform\Newsroom\NewsroomAddress;
use Pressylo\Theme\PublicPage;
use Pressylo\Theme\PublicPages;
use Pressylo\Theme\PublicPageView;
use WP_Comment;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * "/account/": sign in or register, and everything that a reader has. No cache
 * keeps it.
 */
final class ReadersPage implements PublicPage {

	public const KEY = 'account';

	private const LISTS = array( 'for-you', 'saved' );

	/**
	 * What is needed.
	 *
	 * @param ReaderShelf      $shelf        What readers save and follow.
	 * @param ReaderRepository $readers      All of them.
	 * @param PublicPages      $pages        Addresses.
	 * @param NewsroomAddress  $newsroom     Address of the sign-in page.
	 * @param ReaderMessages   $messages     What readers are told.
	 * @param ReaderMarks      $marks        Script for readers.
	 * @param Installation     $installation Knows its address.
	 */
	public function __construct(
		private readonly ReaderShelf $shelf,
		private readonly ReaderRepository $readers,
		private readonly PublicPages $pages,
		private readonly NewsroomAddress $newsroom,
		private readonly ReaderMessages $messages,
		private readonly ReaderMarks $marks,
		private readonly Installation $installation,
	) {
	}

	/**
	 * Its name.
	 */
	public function get_key(): string {
		return self::KEY;
	}

	/**
	 * First part of its address.
	 */
	public function get_base(): string {
		return $this->installation->get_account_bases()[0];
	}

	/**
	 * Leads from an earlier address to the present one.
	 */
	public function forward(): void {
		$parts = explode( '/', NewsroomAddress::read_path(), 2 );
		if ( in_array( $parts[0], array_slice( $this->installation->get_account_bases(), 1 ), true ) ) {
			wp_safe_redirect( $this->pages->get_url( self::KEY, sanitize_text_field( $parts[1] ?? '' ) ), 301, 'Pressylo' );
			exit;
		}
	}

	/**
	 * What it shows.
	 *
	 * @param string $path Name of a part, or empty.
	 * @param int    $page Number of the page.
	 */
	public function open( string $path, int $page ): ?PublicPageView {
		$labels = array(
			'for-you'   => __( 'For you', 'pressylo' ),
			'saved'     => __( 'Saved', 'pressylo' ),
			'following' => __( 'Following', 'pressylo' ),
			'history'   => __( 'Read lately', 'pressylo' ),
			'messages'  => __( 'Messages', 'pressylo' ),
			'comments'  => __( 'My comments', 'pressylo' ),
			'profile'   => __( 'My data', 'pressylo' ),
		);
		if ( ! $this->messages->has_any_type() && ! has_action( 'pressylo_reader_messages_panel' ) ) {
			unset( $labels['messages'] );
		}
		$user = wp_get_current_user();
		if ( 'email' === $path ) {
			return $this->show( 'email', __( 'Confirm your email address', 'pressylo' ), array() );
		}
		if ( ! $user->exists() ) {
			return '' === $path || isset( $labels[ $path ] ) ? $this->show( 'welcome', __( 'Your account', 'pressylo' ), array() ) : null;
		}
		$part = '' === $path ? 'for-you' : $path;
		if ( ! isset( $labels[ $part ] ) || ( $page > 1 && ! in_array( $part, self::LISTS, true ) ) ) {
			return null;
		}
		$tabs = array();
		foreach ( $labels as $key => $label ) {
			$tabs[] = array(
				'name'       => $label,
				'url'        => $this->pages->get_url( self::KEY, 'for-you' === $key ? '' : $key ),
				'is_current' => $key === $part,
			);
		}
		if ( ! in_array( $part, self::LISTS, true ) ) {
			return $this->show( $part, $labels[ $part ], $tabs );
		}
		$size  = max( 1, (int) get_option( 'posts_per_page' ) );
		$found = 'saved' === $part ? $this->shelf->list_saved( $user->ID, $page, $size ) : $this->shelf->list_new( $user->ID, $page, $size );
		$last  = 'for-you' === $part && 1 === $page ? $this->readers->visit( $user->ID ) : '';
		return $this->show(
			$part,
			$labels[ $part ],
			$tabs,
			$found['ids'],
			$found['has_more'] ? $page * $size + 1 : ( $page - 1 ) * $size + count( $found['ids'] ),
			'' === $last ? 0 : count( array_filter( $found['ids'], static fn( int $id ): bool => (string) get_post_field( 'post_date_gmt', $id ) > $last ) )
		);
	}

	/**
	 * One part.
	 *
	 * @param string                                                   $part      Its name.
	 * @param string                                                   $title     Its title.
	 * @param list<array{name: string, url: string, is_current: bool}> $tabs      Links to all parts.
	 * @param list<int>                                                $articles  Articles of a list.
	 * @param int                                                      $count     How many there are in all.
	 * @param int                                                      $new_count How many are new since the last visit.
	 */
	private function show( string $part, string $title, array $tabs, array $articles = array(), int $count = 0, int $new_count = 0 ): PublicPageView {
		return new PublicPageView(
			$title,
			array(
				'part'      => $part,
				'is_list'   => in_array( $part, self::LISTS, true ),
				'tabs'      => $tabs,
				'new_count' => $new_count,
			),
			$articles,
			$count,
			is_indexed: false,
			is_cacheable: false
		);
	}

	/**
	 * Prints what the plugin itself shows on a part: forms and words.
	 */
	public function print_panel(): void {
		$view = $this->pages->get_current_view();
		if ( self::KEY !== $this->pages->get_current_key() || ! $view ) {
			return;
		}
		$user    = wp_get_current_user();
		$account = array(
			'part'         => (string) $view->data['part'],
			'new_count'    => (int) $view->data['new_count'],
			'has_articles' => array() !== $view->article_ids,
			'user'         => $user,
			'is_reader'    => Readers::is_reader( $user ),
			'is_open'      => Readers::is_open(),
			'messages'     => 'messages' === $view->data['part'] ? $this->messages->read( $user ) : array(),
			'has_email'    => 'messages' === $view->data['part'] && $this->messages->has_email( $user->ID ),
			'comments'     => 'comments' === $view->data['part'] ? self::list_comments( $user->ID ) : array(),
			'follows'      => 'following' === $view->data['part'] ? $this->shelf->list_followed( $user->ID ) : array(),
			'sign_in_url'  => add_query_arg( 'return_to', rawurlencode( $this->read_return_url() ), $this->newsroom->get_url( 'login' ) ),
			'security_url' => $this->newsroom->get_url( 'login/security' ),
			'sign_out_url' => wp_logout_url( home_url( '/' ) ),
		);
		PublicForms::enqueue();
		$this->marks->enqueue();
		require dirname( PRESSYLO_FILE ) . '/templates/forms/account.php';
	}

	/**
	 * The newest comments of a person, also those that wait.
	 *
	 * @param int $user_id WordPress user.
	 * @return list<WP_Comment>
	 */
	private static function list_comments( int $user_id ): array {
		$found = get_comments(
			array(
				'user_id' => $user_id,
				'number'  => 50,
				'type'    => 'comment',
			)
		);
		return array_values( array_filter( is_array( $found ) ? $found : array(), static fn( mixed $comment ): bool => $comment instanceof WP_Comment ) );
	}

	/**
	 * What stands in place of the form when only people with an account may
	 * comment.
	 */
	public function write_sign_in_hint(): string {
		return sprintf(
			'<p class="must-log-in"><a href="%1$s">%2$s</a></p>',
			esc_url( add_query_arg( 'return_to', rawurlencode( (string) get_permalink() ), $this->pages->get_url( self::KEY ) ) ),
			esc_html__( 'Sign in or make an account to write a comment.', 'pressylo' )
		);
	}

	/**
	 * Page of this website from which somebody comes.
	 */
	private function read_return_url(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only an address, which is checked.
		$wanted = isset( $_GET['return_to'] ) && is_string( $_GET['return_to'] ) ? esc_url_raw( wp_unslash( $_GET['return_to'] ) ) : '';
		return wp_validate_redirect( $wanted, $this->pages->get_url( self::KEY ) );
	}
}
