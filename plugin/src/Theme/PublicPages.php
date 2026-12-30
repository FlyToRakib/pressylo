<?php
/**
 * Shows our own pages on the website.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Theme;

use Pressylo\Core\Container;
use Pressylo\Extension\ModuleRegistry;
use Pressylo\Platform\Newsroom\NewsroomPage;
use WP_Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gives them an address and a file. A file of the theme comes first, so every
 * theme works and ours looks better.
 */
final class PublicPages {

	/**
	 * First parts of all addresses that Pressylo needs, also of modules that
	 * are off. No page or section can take them.
	 */
	public const RESERVED = array( 'account', 'author', 'classifieds', 'corrections', 'coverage', 'date', 'e-paper', 'feed', 'latest', 'newsletters', 'page', 'preview', 'search', 'tips', 'topic' );

	private const PAGE = 'pressylo_page';

	private const PATH = 'pressylo_path';

	/**
	 * Which rules WordPress has saved.
	 */
	private const OPTION = 'pressylo_page_rules';

	/**
	 * Raised when the form of the rules changes.
	 */
	private const RULES_VERSION = '1';

	/**
	 * The page that this request shows.
	 *
	 * @var PublicPage|null
	 */
	private ?PublicPage $page = null;

	/**
	 * What is on it.
	 *
	 * @var PublicPageView|null
	 */
	private ?PublicPageView $view = null;

	/**
	 * What is needed.
	 *
	 * @param ModuleRegistry $modules   They bring the pages.
	 * @param Container      $container Makes the pages.
	 */
	public function __construct(
		private readonly ModuleRegistry $modules,
		private readonly Container $container,
	) {
	}

	/**
	 * Connects them with WordPress.
	 *
	 * @param Container $container Services.
	 */
	public static function register( Container $container ): void {
		$pages = static fn(): self => $container->get( self::class );
		add_filter( 'query_vars', static fn( array $names ): array => array( ...$names, self::PAGE, self::PATH ) );
		add_filter( 'rewrite_rules_array', static fn( mixed $rules ): array => $pages()->add_rules( is_array( $rules ) ? $rules : array() ) );
		add_action( 'init', static fn() => $pages()->refresh_rules(), 99 );
		add_action( 'parse_query', static fn( WP_Query $query ) => $pages()->open( $query ) );
		add_filter( 'posts_pre_query', static fn( mixed $posts, WP_Query $query ): mixed => $query->is_main_query() ? $pages()->list_articles( $posts, $query ) : $posts, 5, 2 );
		add_filter( 'pre_handle_404', static fn( mixed $is_handled ): bool => true === $is_handled || null !== $pages()->view );
		add_filter( 'template_include', static fn( string $file ): string => $pages()->choose_file( $file ) );
		add_filter( 'redirect_canonical', static fn( mixed $url ): mixed => $pages()->view ? false : $url );
		add_filter( 'document_title_parts', static fn( array $parts ): array => $pages()->view ? array( 'title' => $pages()->view->title ) + $parts : $parts );
		add_filter( 'body_class', static fn( array $classes ): array => $pages()->page ? array( ...$classes, 'pressylo-page-' . str_replace( '_', '-', $pages()->page->get_key() ) ) : $classes );
		add_filter( 'wp_robots', static fn( array $robots ): array => $pages()->view && ! $pages()->view->is_indexed ? array( 'noindex' => true ) + $robots : $robots );
	}

	/**
	 * Address of one of the pages.
	 *
	 * @param string $key  Its name.
	 * @param string $path Rest of the address.
	 * @return string Empty when the module is off.
	 */
	public function get_url( string $key, string $path = '' ): string {
		$page = $this->get_all()[ $key ] ?? null;
		if ( ! $page ) {
			return '';
		}
		$path = trim( $path, '/' );
		global $wp_rewrite;
		if ( ! $wp_rewrite->using_permalinks() || ! isset( $wp_rewrite->wp_rewrite_rules()[ self::write_rule( $page->get_base() ) ] ) ) {
			return add_query_arg(
				array_filter(
					array(
						self::PAGE => $key,
						self::PATH => rawurlencode( $path ),
					)
				),
				home_url( '/' )
			);
		}
		return home_url( user_trailingslashit( "/{$page->get_base()}" . ( '' === $path ? '' : "/{$path}" ) ) );
	}

	/**
	 * Name of the page that is shown. Empty on other pages.
	 */
	public function get_current_key(): string {
		return $this->page ? $this->page->get_key() : '';
	}

	/**
	 * What is on the page that is shown.
	 */
	public function get_current_view(): ?PublicPageView {
		return $this->view;
	}

	/**
	 * All pages of the modules that are on.
	 *
	 * @return array<string, PublicPage>
	 */
	private function get_all(): array {
		$pages = array();
		foreach ( $this->modules->get_enabled() as $module ) {
			foreach ( $module->get_public_pages() as $class_name ) {
				$page                      = $this->container->get( $class_name );
				$pages[ $page->get_key() ] = $page;
			}
		}
		return $pages;
	}

	/**
	 * Asks WordPress for new rules when a module was switched on or off.
	 */
	private function refresh_rules(): void {
		$pages = array();
		foreach ( $this->modules->get_enabled() as $module ) {
			$pages = array( ...$pages, ...$module->get_public_pages() );
		}
		$signature = self::RULES_VERSION . ':' . md5( implode( ',', $pages ) );
		if ( get_option( self::OPTION ) !== $signature ) {
			update_option( self::OPTION, $signature, true );
			update_option( 'rewrite_rules', '' );
		}
	}

	/**
	 * Adds our addresses. An existing page of the website is never hidden.
	 *
	 * @param array<string, string> $rules Rules of WordPress.
	 * @return array<string, string>
	 */
	private function add_rules( array $rules ): array {
		$own = array();
		foreach ( $this->get_all() as $key => $page ) {
			if ( ! get_page_by_path( $page->get_base() ) ) {
				$own += array(
					self::write_rule( $page->get_base() ) => 'index.php?' . self::PAGE . "={$key}&paged=\$matches[1]",
					self::write_rule( $page->get_base(), '/(.+?)' ) => 'index.php?' . self::PAGE . "={$key}&" . self::PATH . '=$matches[1]&paged=$matches[2]',
				);
			}
		}
		return $own + $rules;
	}

	/**
	 * Pattern of WordPress for our addresses.
	 *
	 * @param string $base First part.
	 * @param string $path Pattern for the rest.
	 */
	private static function write_rule( string $base, string $path = '' ): string {
		return '^' . preg_quote( $base, '~' ) . $path . '(?:/page/([0-9]{1,6}))?/?$';
	}

	/**
	 * Finds out what the page shows.
	 *
	 * @param WP_Query $query The query of WordPress.
	 */
	private function open( WP_Query $query ): void {
		$key = $query->get( self::PAGE );
		if ( ! $query->is_main_query() || is_admin() || ! is_string( $key ) || '' === $key ) {
			return;
		}
		$query->is_home = false;
		$path           = $query->get( self::PATH );
		$page           = $this->get_all()[ $key ] ?? null;
		$view           = $page?->open( is_string( $path ) ? trim( $path, '/' ) : '', max( 1, (int) $query->get( 'paged' ) ) );
		if ( ! $page || ! $view ) {
			$query->set_404();
			status_header( 404 );
			nocache_headers();
			return;
		}
		$this->page        = $page;
		$this->view        = $view;
		$query->is_archive = true;
		if ( ! $view->is_cacheable ) {
			NewsroomPage::forbid_caching();
		}
	}

	/**
	 * The articles of our page are the list of WordPress.
	 *
	 * @param mixed    $posts What another plugin has found, or null.
	 * @param WP_Query $query The query of WordPress.
	 */
	private function list_articles( mixed $posts, WP_Query $query ): mixed {
		if ( ! $this->view ) {
			return $posts;
		}
		$size                 = max( 1, (int) $query->get( 'posts_per_page' ) );
		$query->found_posts   = max( 0, $this->view->article_count );
		$query->max_num_pages = max( 0, (int) ceil( $this->view->article_count / $size ) );
		return array_values( array_filter( array_map( get_post( ... ), $this->view->article_ids ) ) );
	}

	/**
	 * The file of the theme, or our own simple one.
	 *
	 * @param string $file What WordPress has chosen.
	 */
	private function choose_file( string $file ): string {
		if ( ! $this->page ) {
			return $file;
		}
		$name  = str_replace( '_', '-', $this->page->get_key() ) . '.php';
		$found = locate_template( "pressylo/{$name}" );
		return '' === $found ? dirname( PRESSYLO_FILE ) . "/templates/pages/{$name}" : $found;
	}
}
