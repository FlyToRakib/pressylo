<?php
/**
 * Leads old addresses to new ones.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

use Pressylo\Core\Container;
use Pressylo\Modules\Articles\Articles;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Limits\RateLimiter;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Works only when WordPress finds nothing, so a normal page costs nothing and
 * an entry never hides a page that exists. Articles need no entry, because
 * their number finds them.
 */
final class Redirects {

	/**
	 * Permanent, for now, and gone for ever.
	 */
	public const CODES = array( 301, 302, 410 );

	private const MOST_MISSING     = 1000;
	private const MOST_IN_A_MINUTE = 60;

	/**
	 * Addresses that only attackers and programs ask for.
	 */
	private const NOISE = '~\\.(?!html?$)[a-z0-9]{1,6}$|/\\.|/wp-|/cgi-bin|/xmlrpc|[<>"\\x00-\\x1f]|//~i';

	/**
	 * What is needed.
	 *
	 * @param RedirectRepository $rows    The entries.
	 * @param RateLimiter        $limiter Protects the database.
	 */
	public function __construct(
		private readonly RedirectRepository $rows,
		private readonly RateLimiter $limiter,
	) {
	}

	/**
	 * Connects it with WordPress.
	 *
	 * @param Container $container Services.
	 */
	public static function register( Container $container ): void {
		// After the articles and sections, which find their own way at 10.
		add_action( 'template_redirect', static fn() => $container->get( self::class )->answer(), 20 );
		foreach ( array( 'article_published', 'article_unpublished' ) as $event ) {
			add_action(
				"pressylo_{$event}",
				static function ( array $payload ) use ( $container, $event ): void {
					$post = get_post( (int) $payload['article_id'] );
					if ( $post instanceof WP_Post ) {
						$container->get( self::class )->note_article( $post, 'article_unpublished' === $event );
					}
				}
			);
		}
	}

	/**
	 * Leads the reader on, or remembers the address.
	 */
	private function answer(): void {
		if ( ! is_404() ) {
			return;
		}
		$method = isset( $_SERVER['REQUEST_METHOD'] ) && is_string( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Only compared.
		$url    = isset( $_SERVER['REQUEST_URI'] ) && is_string( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$path   = self::read_path( $url );
		if ( ! in_array( $method, array( 'GET', 'HEAD' ), true ) || '' === $path || '/' === $path ) {
			return;
		}
		$row     = $this->rows->find_by_path( $path );
		$is_busy = 1 === preg_match( self::NOISE, $path ) || $this->limiter->count( 'missing_addresses', self::MOST_IN_A_MINUTE, MINUTE_IN_SECONDS ) > 0;
		if ( ! $is_busy ) {
			$row ? $this->rows->count_hit( $row['id'] ) : $this->rows->add_missing( $path );
		}
		if ( ! $row || $row['is_missing'] ) {
			return;
		}
		if ( 410 === $row['status_code'] ) {
			status_header( 410 );
			return;
		}
		$query  = (string) wp_parse_url( $url, PHP_URL_QUERY );
		$target = str_starts_with( $row['target'], '/' ) ? self::get_origin() . $row['target'] : $row['target'];
		if ( '' !== $query && str_starts_with( $row['target'], '/' ) ) {
			// Tracking parts stay, so the numbers are right.
			$target .= ( str_contains( $target, '?' ) ? '&' : '?' ) . $query;
		}
		wp_redirect( $target, $row['status_code'], 'Pressylo' ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- The target was saved by a person who may manage redirects, never sent with the request.
		exit;
	}

	/**
	 * A removed article answers "gone", until it is published again.
	 *
	 * @param WP_Post $post       The article.
	 * @param bool    $is_removed Whether it was taken away.
	 */
	private function note_article( WP_Post $post, bool $is_removed ): void {
		$address = self::get_public_address( $post );
		if ( $is_removed ) {
			$this->note_removal( $address );
			return;
		}
		$path = self::read_path( $address );
		if ( '' !== $path && '/' !== $path ) {
			$this->rows->forget( $path, true );
		}
	}

	/**
	 * A page is gone for ever. What a person has entered for it stays.
	 *
	 * @param string $address Its address.
	 */
	public function note_removal( string $address ): void {
		$path = self::read_path( $address );
		if ( '' === $path || '/' === $path ) {
			return;
		}
		$row = $this->rows->find_by_path( $path );
		if ( $row && ! $row['is_missing'] ) {
			return;
		}
		$this->rows->forget( $path );
		$this->rows->insert( self::write_record( $path, '', 410 ) );
	}

	/**
	 * A page has got another address. What a person has entered for the old one stays.
	 *
	 * @param string $before Old address.
	 * @param string $now    New address.
	 */
	public function note_move( string $before, string $now ): void {
		$path   = self::read_path( $before );
		$target = self::clean_target( $now );
		$next   = self::read_path( $target );
		if ( '' === $target || in_array( $path, array( '', '/', $next ), true ) || mb_strlen( $path ) > 500 ) {
			return;
		}
		$row = $this->rows->find_by_path( $path );
		if ( $row && ! $row['is_missing'] && 0 !== $row['created_by'] ) {
			return;
		}
		// There is a page at the new address, so nothing leads away from it.
		$back = $this->rows->find_by_path( $next );
		if ( $back && 0 === $back['created_by'] ) {
			$this->rows->forget( $next );
		}
		$this->rows->forget( $path );
		$this->rows->move_targets( $path, $target );
		$this->rows->insert( self::write_record( $path, $target, 301 ) );
	}

	/**
	 * Address that an article has, or had, for readers.
	 *
	 * @param WP_Post $post The article, in any state.
	 */
	public static function get_public_address( WP_Post $post ): string {
		$public              = clone $post;
		$public->post_status = 'publish';
		$public->post_name   = (string) preg_replace( '/__trashed(?:-\\d+)?$/D', '', $post->post_name );
		return (string) get_permalink( $public );
	}

	/**
	 * Saves an entry.
	 *
	 * @param string $from    Old address.
	 * @param string $target  New address. Empty for "gone".
	 * @param int    $code    One of CODES.
	 * @param int    $user_id Who saves it.
	 * @return array<string, mixed> The entry.
	 * @throws ActionException When it cannot work.
	 */
	public function save( string $from, string $target, int $code, int $user_id ): array {
		$path   = self::read_path( $from );
		$target = 410 === $code ? '' : self::clean_target( $target );
		$errors = array();
		if ( '' === $path || '/' === $path || mb_strlen( $path ) > 500 ) {
			$errors['path'] = __( 'Enter an address of this website, for example /old-page.', 'pressylo' );
		} elseif ( url_to_postid( home_url( $path ) ) > 0 ) {
			$errors['path'] = __( 'There is a page at this address. Unpublish it first.', 'pressylo' );
		}
		if ( 410 !== $code && '' === $target ) {
			$errors['target'] = __( 'Enter where readers should go, for example /new-page or https://example.com/page.', 'pressylo' );
		}
		if ( $errors ) {
			throw ActionException::invalid_input( array_map( esc_html( ... ), $errors ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Escaped in this line.
		}
		// One step for readers, never a chain.
		$next = str_starts_with( $target, '/' ) ? $this->rows->find_by_path( self::read_path( $target ) ) : null;
		if ( $next && ! $next['is_missing'] && 410 !== $next['status_code'] ) {
			$target = $next['target'];
		}
		if ( str_starts_with( $target, '/' ) && self::read_path( $target ) === $path ) {
			throw ActionException::invalid_input( array( 'target' => esc_html__( 'This leads back to the old address.', 'pressylo' ) ) );
		}
		$row = $this->rows->find_by_path( $path );
		if ( $row && ! $row['is_missing'] && 0 !== $row['created_by'] ) {
			throw ActionException::invalid_input( array( 'path' => esc_html__( 'This address has an entry already.', 'pressylo' ) ) );
		}
		$this->rows->forget( $path );
		if ( '' !== $target ) {
			$this->rows->move_targets( $path, $target );
		}
		$id = $this->rows->insert( self::write_record( $path, $target, $code ), $user_id );
		return $this->rows->find( $id, AccessScope::everything() ) ?? array();
	}

	/**
	 * Removes what nobody asks for any more.
	 */
	public function clean_up(): void {
		$this->rows->keep_missing( self::MOST_MISSING );
	}

	/**
	 * Fields of an entry for the app.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		$text   = array( 'type' => 'string' );
		$number = array( 'type' => 'integer' );
		return array(
			'id'          => $number,
			'path'        => $text,
			'target'      => $text,
			'status_code' => $number,
			'hit_count'   => $number,
			'last_hit_at' => array( 'type' => array( 'string', 'null' ) ),
			'is_own'      => array( 'type' => 'boolean' ),
		);
	}

	/**
	 * An entry for the app.
	 *
	 * @param array<string, mixed> $row The entry.
	 * @return array<string, mixed>
	 */
	public static function describe( array $row ): array {
		return array(
			'id'          => $row['id'],
			'path'        => $row['path'],
			'target'      => $row['target'],
			'status_code' => $row['status_code'],
			'hit_count'   => $row['hit_count'],
			'last_hit_at' => $row['last_hit_at'],
			// Written by a person, not by the system.
			'is_own'      => 0 !== $row['created_by'],
		);
	}

	/**
	 * Values of a new entry.
	 *
	 * @param string $path   Old address.
	 * @param string $target New address.
	 * @param int    $code   Answer.
	 * @return array<string, mixed>
	 */
	private static function write_record( string $path, string $target, int $code ): array {
		return array(
			'path_hash'   => hash( 'sha256', $path ),
			'path'        => $path,
			'target'      => $target,
			'status_code' => $code,
			'hit_count'   => 0,
			'is_missing'  => false,
			'last_hit_at' => null,
		);
	}

	/**
	 * Address without domain, question and last slash. Empty for another website.
	 *
	 * @param string $url An address, with or without the domain.
	 */
	public static function read_path( string $url ): string {
		$parts = wp_parse_url( trim( $url ) );
		if ( ! is_array( $parts ) || ( isset( $parts['host'] ) && wp_parse_url( home_url(), PHP_URL_HOST ) !== $parts['host'] ) ) {
			return '';
		}
		$path = rawurldecode( $parts['path'] ?? '' );
		return str_starts_with( $path, '/' ) && wp_check_invalid_utf8( $path ) === $path ? '/' . trim( $path, '/' ) : '';
	}

	/**
	 * Target as it is saved: an own one without the domain.
	 *
	 * @param string $target What was entered.
	 */
	private static function clean_target( string $target ): string {
		$target = esc_url_raw( trim( $target ), array( 'http', 'https' ) );
		$parts  = wp_parse_url( $target );
		if ( '' === $target || ! is_array( $parts ) || mb_strlen( $target ) > 2000 ) {
			return '';
		}
		if ( isset( $parts['host'] ) && wp_parse_url( home_url(), PHP_URL_HOST ) !== $parts['host'] ) {
			return $target;
		}
		$path = $parts['path'] ?? '/';
		return str_starts_with( $path, '/' ) ? '/' . ltrim( $path, '/' ) . ( isset( $parts['query'] ) ? "?{$parts['query']}" : '' ) : '';
	}

	/**
	 * Domain of this website with "https://".
	 */
	private static function get_origin(): string {
		$parts = (array) wp_parse_url( home_url() );
		return ( $parts['scheme'] ?? 'https' ) . '://' . ( $parts['host'] ?? '' ) . ( isset( $parts['port'] ) ? ":{$parts['port']}" : '' );
	}
}
