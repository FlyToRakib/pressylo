<?php
/**
 * Pages that have got another address.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

use Pressylo\Core\Container;
use Pressylo\Modules\Articles\SiteAddresses;
use Pressylo\Modules\Authors\PublicAuthors;
use Pressylo\Modules\Taxonomy\Terms;
use Pressylo\Theme\PublicPages;
use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Topics, authors and special coverage. Whoever has the old address is led to
 * the new one. Articles find their own way, and sections of our addresses, too.
 */
final class MovedAddresses {

	/**
	 * Addresses before a change.
	 *
	 * @var array<int, string>
	 */
	private array $before = array();

	/**
	 * What is needed.
	 *
	 * @param Redirects     $redirects Leads readers on.
	 * @param SiteAddresses $sections  Remembers sections itself, when it is in use.
	 * @param PublicAuthors $authors   Pages of authors.
	 * @param PublicPages   $pages     Addresses of our pages.
	 */
	public function __construct(
		private readonly Redirects $redirects,
		private readonly SiteAddresses $sections,
		private readonly PublicAuthors $authors,
		private readonly PublicPages $pages,
	) {
	}

	/**
	 * Connects it with WordPress. Nothing is loaded before something changes.
	 *
	 * @param Container $container Services.
	 */
	public static function register( Container $container ): void {
		add_action( 'edit_terms', static fn( int $id, string $taxonomy ) => $container->get( self::class )->remember( $id, $taxonomy ), 10, 2 );
		add_action( 'edited_term', static fn( int $id, int $row_id, string $taxonomy ) => $container->get( self::class )->on_changed( $id, $taxonomy ), 10, 3 );
		add_action( 'pre_delete_term', static fn( int $id, string $taxonomy ) => $container->get( self::class )->on_deleted( $id, $taxonomy ), 10, 2 );
		add_action(
			'pressylo_author_profile_updated',
			static function ( array $payload ) use ( $container ): void {
				$container->get( Redirects::class )->note_move( PublicAuthors::get_url( $payload['old_slug'] ), PublicAuthors::get_url( $payload['slug'] ) );
			}
		);
		add_action( 'pressylo_author_profile_merged', static fn( array $payload ) => $container->get( self::class )->on_author_merged( $payload['slug'], $payload['replacement_id'] ) );
		add_action( 'pressylo_coverage_updated', static fn( array $payload ) => $container->get( self::class )->on_coverage_changed( empty( $payload['url'] ) ? '' : $payload['old_slug'] ?? '', $payload['slug'] ?? '' ) );
	}

	/**
	 * Remembers where it is now.
	 *
	 * @param int    $id       Section or topic.
	 * @param string $taxonomy Kind.
	 */
	private function remember( int $id, string $taxonomy ): void {
		if ( $this->is_ours( $taxonomy ) ) {
			$this->before[ $id ] = self::get_address( $id, $taxonomy );
		}
	}

	/**
	 * It may have another address now.
	 *
	 * @param int    $id       Section or topic.
	 * @param string $taxonomy Kind.
	 */
	private function on_changed( int $id, string $taxonomy ): void {
		if ( isset( $this->before[ $id ] ) ) {
			$this->redirects->note_move( $this->before[ $id ], self::get_address( $id, $taxonomy ) );
			unset( $this->before[ $id ] );
		}
	}

	/**
	 * Its articles went to another one, and so do its readers.
	 *
	 * @param int    $id       Section or topic.
	 * @param string $taxonomy Kind.
	 */
	private function on_deleted( int $id, string $taxonomy ): void {
		if ( $this->is_ours( $taxonomy ) ) {
			$replacement = Terms::find_replacement( $id, $taxonomy );
			$address     = self::get_address( $id, $taxonomy );
			$replacement ? $this->redirects->note_move( $address, self::get_address( $replacement, $taxonomy ) ) : $this->redirects->note_removal( $address );
		}
	}

	/**
	 * Two profiles became one.
	 *
	 * @param string $slug           Of the one that is gone.
	 * @param int    $replacement_id The one that stays.
	 */
	private function on_author_merged( string $slug, int $replacement_id ): void {
		$author = $this->authors->find( $replacement_id );
		if ( $author ) {
			$this->redirects->note_move( PublicAuthors::get_url( $slug ), $author['url'] );
		}
	}

	/**
	 * A special coverage was changed.
	 *
	 * @param string $old_slug Before. Empty for a draft, whose address nobody may know.
	 * @param string $slug     Now.
	 */
	private function on_coverage_changed( string $old_slug, string $slug ): void {
		if ( '' !== $old_slug && $old_slug !== $slug ) {
			$this->redirects->note_move( $this->pages->get_url( 'coverage', $old_slug ), $this->pages->get_url( 'coverage', $slug ) );
		}
	}

	/**
	 * Whether this kind needs our help.
	 *
	 * @param string $taxonomy Kind.
	 */
	private function is_ours( string $taxonomy ): bool {
		return Terms::TOPIC === $taxonomy || ( Terms::SECTION === $taxonomy && ! $this->sections->is_active() );
	}

	/**
	 * Address of a section or topic. Empty when there is none.
	 *
	 * @param int    $id       Section or topic.
	 * @param string $taxonomy Kind.
	 */
	private static function get_address( int $id, string $taxonomy ): string {
		$term = $id ? get_term( $id, $taxonomy ) : null;
		$url  = $term instanceof WP_Term ? get_term_link( $term ) : '';
		return is_string( $url ) ? $url : '';
	}
}
