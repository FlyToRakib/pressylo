<?php
/**
 * Authors that another plugin has left.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Authors;

use Pressylo\Platform\Data\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Co-Authors Plus and PublishPress Authors both keep the authors of a post as
 * terms of the taxonomy "author". It is read directly, because it may be that
 * the plugin is off already. Nothing of it is changed.
 */
final class OldAuthors {

	private const TAXONOMY = 'author';
	private const PREFIX   = 'cap-';
	private const OPTION   = 'pressylo_old_authors';

	/**
	 * Profiles that were found or made in this turn, by term.
	 *
	 * @var array<int, int>
	 */
	private array $profile_ids = array();

	/**
	 * What is needed.
	 *
	 * @param Database                $database Reads the terms.
	 * @param AuthorProfiles          $profiles Makes profiles.
	 * @param AuthorProfileRepository $rows     Finds profiles.
	 * @param ArticleBylineRepository $bylines  Who made what.
	 */
	public function __construct(
		private readonly Database $database,
		private readonly AuthorProfiles $profiles,
		private readonly AuthorProfileRepository $rows,
		private readonly ArticleBylineRepository $bylines,
	) {
	}

	/**
	 * What the app gets.
	 *
	 * @return array{state: string, author_count: int, article_count: int}
	 */
	public function describe(): array {
		global $wpdb;
		$state = (string) get_option( self::OPTION, 'none' );
		$row   = 'none' === $state ? $this->database->select_row(
			"SELECT COUNT(DISTINCT t.term_taxonomy_id) AS author_count, COUNT(DISTINCT r.object_id) AS article_count FROM %i t JOIN %i r ON r.term_taxonomy_id = t.term_taxonomy_id JOIN %i p ON p.ID = r.object_id WHERE t.taxonomy = %s AND p.post_type = 'post'",
			array( $wpdb->term_taxonomy, $wpdb->term_relationships, $wpdb->posts, self::TAXONOMY )
		) : null;
		return array(
			'state'         => $state,
			'author_count'  => (int) ( $row['author_count'] ?? 0 ),
			'article_count' => (int) ( $row['article_count'] ?? 0 ),
		);
	}

	/**
	 * Remembers what happens now.
	 *
	 * @param string $state "running" or "done".
	 */
	public function set_state( string $state ): void {
		update_option( self::OPTION, $state, false );
	}

	/**
	 * The next articles with such authors.
	 *
	 * @param int $after_id Only newer ones.
	 * @param int $most     How many.
	 * @return list<int>
	 */
	public function find_articles( int $after_id, int $most ): array {
		global $wpdb;
		$rows = $this->database->select_rows(
			"SELECT DISTINCT r.object_id FROM %i t JOIN %i r ON r.term_taxonomy_id = t.term_taxonomy_id JOIN %i p ON p.ID = r.object_id WHERE t.taxonomy = %s AND p.post_type = 'post' AND r.object_id > %d ORDER BY r.object_id LIMIT %d",
			array( $wpdb->term_taxonomy, $wpdb->term_relationships, $wpdb->posts, self::TAXONOMY, $after_id, $most )
		);
		return array_map( intval( ... ), array_column( $rows, 'object_id' ) );
	}

	/**
	 * Gives an article its old authors. A byline that somebody has chosen in
	 * the Newsroom stays.
	 *
	 * @param int $article_id The article.
	 * @param int $user_id    Who started it.
	 */
	public function take_over( int $article_id, int $user_id ): void {
		global $wpdb;
		$writer  = (int) get_post_field( 'post_author', $article_id );
		$present = $this->bylines->get_for( array( $article_id ) )[ $article_id ] ?? array();
		if ( count( $present ) > 1 || ( $present && $writer !== $present[0]['user_id'] ) ) {
			return;
		}
		$terms = $this->database->select_rows(
			'SELECT n.term_id, n.name, n.slug, t.description FROM %i r JOIN %i t ON t.term_taxonomy_id = r.term_taxonomy_id JOIN %i n ON n.term_id = t.term_id WHERE r.object_id = %d AND t.taxonomy = %s ORDER BY r.term_order, n.term_id',
			array( $wpdb->term_relationships, $wpdb->term_taxonomy, $wpdb->terms, $article_id, self::TAXONOMY )
		);
		$ids   = array();
		foreach ( $terms as $term ) {
			$term_id                         = (int) $term['term_id'];
			$this->profile_ids[ $term_id ] ??= $this->find_or_create( $term_id, (string) $term['name'], (string) $term['slug'], (string) $term['description'], $user_id );
			$ids[]                           = $this->profile_ids[ $term_id ];
		}
		$ids = array_values( array_unique( array_filter( $ids ) ) );
		if ( ! $ids ) {
			return;
		}
		$this->bylines->save(
			$article_id,
			array_map(
				static fn( int $id ): array => array(
					'author_profile_id' => $id,
					'credit_role'       => CreditRole::Reporter->value,
				),
				$ids
			)
		);
		/**
		 * Lets the module of articles bring its copies up to date.
		 *
		 * @param int $article_id The article.
		 */
		do_action( 'pressylo_bylines_replaced', $article_id );
	}

	/**
	 * Profile of an old author.
	 *
	 * @param int    $term_id     The term.
	 * @param string $name        Its name.
	 * @param string $slug        Its address.
	 * @param string $description Its description.
	 * @param int    $user_id     Who started it.
	 */
	private function find_or_create( int $term_id, string $name, string $slug, string $description, int $user_id ): int {
		$guest = str_starts_with( $slug, self::PREFIX ) ? $this->read_guest( $slug ) : array(
			'account'      => (int) get_term_meta( $term_id, 'user_id', true ),
			'display_name' => $name,
			'biography'    => $description,
			'photo_id'     => (int) get_term_meta( $term_id, 'avatar', true ),
			'website'      => (string) get_term_meta( $term_id, 'user_url', true ),
		);
		if ( $guest['account'] && get_userdata( $guest['account'] ) ) {
			return $this->profiles->get_id_for_user( $guest['account'] );
		}
		$address = str_starts_with( $slug, self::PREFIX ) ? substr( $slug, strlen( self::PREFIX ) ) : $slug;
		$known   = $this->rows->find_by_slug( mb_substr( urldecode( $address ), 0, 140 ) );
		if ( $known && ! $known['user_id'] ) {
			return $known['id'];
		}
		$words = sanitize_text_field( wp_strip_all_tags( $guest['display_name'] ) );
		return $this->profiles->save(
			array(
				'display_name' => mb_substr( '' === $words ? $address : $words, 0, 150 ),
				'slug'         => $address,
				'biography'    => mb_substr( wp_strip_all_tags( $guest['biography'] ), 0, 5000 ),
				'photo_id'     => wp_attachment_is_image( $guest['photo_id'] ) ? $guest['photo_id'] : 0,
				'links'        => wp_http_validate_url( $guest['website'] ) ? array( 'website' => $guest['website'] ) : array(),
			),
			$user_id
		)[0]['id'];
	}

	/**
	 * A guest or an account of Co-Authors Plus.
	 *
	 * @param string $slug Its address.
	 * @return array{account: int, display_name: string, biography: string, photo_id: int, website: string}
	 */
	private function read_guest( string $slug ): array {
		global $wpdb;
		$post_id = (int) $this->database->select_value( "SELECT ID FROM %i WHERE post_type = 'guest-author' AND post_name = %s", array( $wpdb->posts, $slug ) );
		$read    = static fn( string $name ): string => $post_id ? (string) get_post_meta( $post_id, "cap-{$name}", true ) : '';
		$login   = $read( 'linked_account' );
		$account = $post_id ? ( '' === $login ? false : get_user_by( 'login', $login ) ) : get_user_by( 'slug', substr( $slug, strlen( self::PREFIX ) ) );
		return array(
			'account'      => $account ? $account->ID : 0,
			'display_name' => $read( 'display_name' ),
			'biography'    => $read( 'description' ),
			'photo_id'     => $post_id ? (int) get_post_thumbnail_id( $post_id ) : 0,
			'website'      => $read( 'website' ),
		);
	}
}
