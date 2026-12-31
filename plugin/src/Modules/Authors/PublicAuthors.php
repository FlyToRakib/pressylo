<?php
/**
 * Authors as readers see them.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Authors;

use Pressylo\Modules\Articles\Articles;
use Pressylo\Modules\Taxonomy\DeskRepository;
use Pressylo\Platform\Access\AccessScope;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only profiles that are public have a page. Each one is read once in a request.
 */
final class PublicAuthors {

	/**
	 * Rows by id.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	private array $rows = array();

	/**
	 * Names of all desks, once one is needed.
	 *
	 * @var array<int, string>|null
	 */
	private ?array $desk_names = null;

	/**
	 * What is needed.
	 *
	 * @param AuthorProfileRepository $profiles All profiles.
	 * @param ArticleBylineRepository $bylines  Who made what.
	 * @param DeskRepository          $desks    Names of desks.
	 */
	public function __construct(
		private readonly AuthorProfileRepository $profiles,
		private readonly ArticleBylineRepository $bylines,
		private readonly DeskRepository $desks,
	) {
	}

	/**
	 * Reads many at once.
	 *
	 * @param list<int> $ids Profiles.
	 */
	public function prime( array $ids ): void {
		$missing = array_values( array_diff( array_unique( $ids ), array_keys( $this->rows ) ) );
		if ( $missing ) {
			$this->rows += $this->profiles->find_many( $missing, AccessScope::everything() );
			$photos      = array_values( array_filter( array_column( $this->rows, 'photo_id' ) ) );
			_prime_post_caches( $photos, false, true );
		}
	}

	/**
	 * A public profile.
	 *
	 * @param int $id Its id.
	 * @return array<string, mixed>|null
	 */
	public function find( int $id ): ?array {
		$this->prime( array( $id ) );
		$row = $this->rows[ $id ] ?? null;
		return $row && $row['is_public'] ? $this->describe( $row ) : null;
	}

	/**
	 * All public profiles, by name.
	 *
	 * @param int $limit Most of them.
	 * @return list<array<string, mixed>>
	 */
	public function find_all( int $limit ): array {
		return array_map( $this->describe( ... ), $this->profiles->find_public( $limit ) );
	}

	/**
	 * The profile behind the last part of an address. An account whose name was
	 * there before leads to its profile.
	 *
	 * @param string $slug Last part of the address.
	 * @return array<string, mixed>|null
	 */
	public function find_by_slug( string $slug ): ?array {
		$row = $this->profiles->find_by_slug( urldecode( $slug ) );
		if ( ! $row ) {
			$user = get_user_by( 'slug', $slug );
			$row  = $user ? $this->profiles->find_by_user( $user->ID ) : null;
		}
		return $row && $row['is_public'] ? $this->describe( $row ) : null;
	}

	/**
	 * Whether an account has a profile, public or hidden.
	 *
	 * @param int $user_id The account.
	 */
	public function has_profile( int $user_id ): bool {
		return null !== $this->profiles->find_by_user( $user_id );
	}

	/**
	 * Names of an article.
	 *
	 * @param list<array{author_profile_id: int, credit_role: string, display_name: string, slug: string, user_id: int}> $bylines Its bylines.
	 * @return list<array{id: int, name: string, url: string, credit_role: string, role_label: string, job_title: string, photo_id: int}>
	 */
	public function describe_bylines( array $bylines ): array {
		$this->prime( array_column( $bylines, 'author_profile_id' ) );
		$names = array();
		foreach ( $bylines as $byline ) {
			$row     = $this->rows[ $byline['author_profile_id'] ] ?? null;
			$names[] = array(
				'id'          => $byline['author_profile_id'],
				'name'        => $byline['display_name'],
				'url'         => $row && $row['is_public'] ? self::get_url( $byline['slug'] ) : '',
				'credit_role' => $byline['credit_role'],
				'role_label'  => CreditRole::tryFrom( $byline['credit_role'] )?->get_label() ?? '',
				'job_title'   => $row['job_title'] ?? '',
				'photo_id'    => $row['photo_id'] ?? 0,
			);
		}
		return $names;
	}

	/**
	 * Address of an author's page.
	 *
	 * @param string $slug From the profile.
	 */
	public static function get_url( string $slug ): string {
		global $wp_rewrite;
		$pattern = $wp_rewrite->get_author_permastruct();
		return $pattern ? home_url( user_trailingslashit( str_replace( '%author%', rawurlencode( $slug ), $pattern ) ) ) : add_query_arg( 'author_name', rawurlencode( $slug ), home_url( '/' ) );
	}

	/**
	 * Address for an account, wherever a theme or plugin asks WordPress.
	 *
	 * @param string $url     From WordPress.
	 * @param int    $user_id The account.
	 */
	public function replace_url( string $url, int $user_id ): string {
		$row = $user_id > 0 ? $this->profiles->find_by_user( $user_id ) : null;
		return $row ? self::get_url( $row['slug'] ) : $url;
	}

	/**
	 * A row for readers.
	 *
	 * @param array<string, mixed> $row A profile.
	 * @return array<string, mixed>
	 */
	private function describe( array $row ): array {
		$links = is_array( $row['links'] ) ? $row['links'] : array();
		$email = (string) ( $links['email'] ?? '' );
		unset( $links['email'] );
		if ( $row['desk_id'] ) {
			$this->desk_names ??= array_column( $this->desks->get_all(), 'name', 'id' );
		}
		return array(
			'id'        => $row['id'],
			'name'      => $row['display_name'],
			'slug'      => $row['slug'],
			'url'       => self::get_url( $row['slug'] ),
			'job_title' => $row['job_title'],
			'desk'      => $this->desk_names[ $row['desk_id'] ] ?? '',
			'biography' => $row['biography'],
			'expertise' => $row['expertise'],
			'photo_id'  => $row['photo_id'],
			'email'     => $email,
			'links'     => $links,
		);
	}

	/**
	 * Bylines of some articles.
	 *
	 * @param list<int> $article_ids Articles.
	 * @return array<int, list<array{author_profile_id: int, credit_role: string, display_name: string, slug: string, user_id: int}>>
	 */
	public function read_bylines( array $article_ids ): array {
		$bylines = $this->bylines->get_for( $article_ids );
		$this->prime( array_values( array_merge( array(), ...array_map( static fn( array $names ): array => array_column( $names, 'author_profile_id' ), $bylines ) ) ) );
		return $bylines;
	}
}
