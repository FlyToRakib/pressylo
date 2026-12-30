<?php
/**
 * Work with special coverage.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Coverage;

use Pressylo\Modules\Articles\AddressWords;
use Pressylo\Modules\Articles\Articles;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\RecordChange;
use Pressylo\Platform\Cache\PreparedLists;
use Pressylo\Theme\PublicPages;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Finds, checks and describes packages.
 */
final class CoveragePackages {

	public const MOST_ARTICLES = 200;

	/**
	 * What is needed.
	 *
	 * @param CoveragePackageRepository $packages The packages.
	 * @param CoverageArticleRepository $articles Their articles.
	 * @param PublicPages               $pages    Addresses.
	 * @param PreparedLists             $lists    What readers get.
	 */
	public function __construct(
		private readonly CoveragePackageRepository $packages,
		private readonly CoverageArticleRepository $articles,
		private readonly PublicPages $pages,
		private readonly PreparedLists $lists,
	) {
	}

	/**
	 * A package.
	 *
	 * @param int $id Its id.
	 * @return array<string, mixed>
	 * @throws ActionException When it does not exist.
	 */
	public function find( int $id ): array {
		return $this->packages->find( $id, AccessScope::everything() ) ?? throw ActionException::not_found();
	}

	/**
	 * Fields that a person fills in.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_input_fields(): array {
		return array(
			'title'           => array_diff_key( InputFields::text( 160, 1 ), array( 'default' => true ) ),
			'slug'            => array_diff_key( InputFields::text( 100 ), array( 'default' => true ) ),
			'introduction'    => array_diff_key( InputFields::text( 2000 ), array( 'default' => true ) ),
			'cover_id'        => array_diff_key( InputFields::id( 0 ), array( 'default' => true ) ),
			'live_article_id' => array_diff_key( InputFields::id( 0 ), array( 'default' => true ) ),
			'article_ids'     => array_diff_key( InputFields::ids( self::MOST_ARTICLES ), array( 'default' => true ) ),
		);
	}

	/**
	 * Checks what a person filled in. What was not sent is left out.
	 *
	 * @param array<string, mixed> $input Fields of get_input_fields().
	 * @param int                  $id    The package, 0 for a new one.
	 * @return array<string, mixed> Values for the table.
	 * @throws ActionException When something is wrong.
	 */
	public function read( array $input, int $id = 0 ): array {
		$values = array();
		foreach ( array( 'title', 'introduction' ) as $field ) {
			if ( isset( $input[ $field ] ) ) {
				$values[ $field ] = 'title' === $field ? sanitize_text_field( $input[ $field ] ) : sanitize_textarea_field( $input[ $field ] );
			}
		}
		if ( isset( $values['title'] ) && '' === $values['title'] ) {
			throw ActionException::invalid_input( array( 'title' => esc_html__( 'Please give it a name.', 'pressylo' ) ) );
		}
		$slug = isset( $input['slug'] ) ? sanitize_title( $input['slug'] ) : '';
		if ( '' === $slug && ! $id ) {
			$slug = AddressWords::create( $values['title'] ?? '' );
			$slug = '' === $slug ? 'coverage-' . wp_date( 'Y-m-d' ) : $slug;
			$slug = $this->find_free_slug( $slug );
		}
		if ( '' !== $slug ) {
			$other = $this->packages->find_by_slug( $slug );
			if ( $other && $other['id'] !== $id ) {
				throw ActionException::invalid_input( array( 'slug' => esc_html__( 'Another special coverage has this address.', 'pressylo' ) ) );
			}
			$values['slug'] = $slug;
		}
		if ( isset( $input['cover_id'] ) ) {
			if ( $input['cover_id'] && ! wp_attachment_is_image( $input['cover_id'] ) ) {
				throw ActionException::invalid_input( array( 'cover_id' => esc_html__( 'This picture does not exist.', 'pressylo' ) ) );
			}
			$values['cover_id'] = $input['cover_id'];
		}
		if ( isset( $input['live_article_id'] ) ) {
			self::check_articles( array_filter( array( $input['live_article_id'] ) ), 'live_article_id' );
			$values['live_article_id'] = $input['live_article_id'];
		}
		return $values;
	}

	/**
	 * An address that no package has.
	 *
	 * @param string $slug Wanted.
	 */
	private function find_free_slug( string $slug ): string {
		$free   = $slug;
		$number = 1;
		while ( $this->packages->find_by_slug( $free ) ) {
			++$number;
			$free = "{$slug}-{$number}";
		}
		return $free;
	}

	/**
	 * Saves the articles of a package.
	 *
	 * @param int       $id          The package.
	 * @param list<int> $article_ids In their order.
	 */
	public function save_articles( int $id, array $article_ids ): void {
		$article_ids = array_values( array_unique( $article_ids ) );
		self::check_articles( $article_ids, 'article_ids' );
		$this->articles->replace( $id, $article_ids );
	}

	/**
	 * Refuses what is no article.
	 *
	 * @param int[]  $ids   Articles.
	 * @param string $field Name of the field.
	 * @throws ActionException When one does not exist.
	 */
	private static function check_articles( array $ids, string $field ): void {
		_prime_post_caches( $ids, false, false );
		foreach ( $ids as $id ) {
			$post = get_post( $id );
			if ( ! $post || 'post' !== $post->post_type || 'trash' === $post->post_status ) {
				throw ActionException::invalid_input( array( $field => esc_html__( 'One of these articles does not exist any more.', 'pressylo' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- A name from the code.
			}
		}
	}

	/**
	 * Changes the state of a package.
	 *
	 * @param array<string, mixed> $row     The package.
	 * @param int                  $version What the person has seen.
	 * @param CoverageStatus       $status  The new state.
	 * @param ActionContext        $context Who wants it.
	 * @return array<string, mixed> What describe() says.
	 */
	public function change_status( array $row, int $version, CoverageStatus $status, ActionContext $context ): array {
		$changes = array( 'status' => $status->value );
		if ( CoverageStatus::Published === $status && ! $row['published_at'] ) {
			$changes['published_at'] = gmdate( 'Y-m-d H:i:s' );
		}
		$this->packages->update( $row['id'], $changes, $version );
		$context->record_change( RecordChange::create( 'coverage_package', $row['id'], $row['title'], array( 'status' => $row['status'] ), array( 'status' => $status->value ) ) );
		$context->raise_event( CoverageStatus::Published === $status ? 'coverage_published' : 'coverage_archived', array( 'coverage_id' => $row['id'] ) );
		$this->lists->mark_as_old();
		return $this->describe( $this->find( $row['id'] ) );
	}

	/**
	 * Schema of describe().
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		$text   = array( 'type' => 'string' );
		$number = array( 'type' => 'integer' );
		return array(
			'id'              => $number,
			'version'         => $number,
			'title'           => $text,
			'slug'            => $text,
			'introduction'    => $text,
			'url'             => $text,
			'cover_id'        => $number,
			'cover_url'       => $text,
			'status'          => InputFields::choice( array_column( CoverageStatus::cases(), 'value' ) ),
			'live_article_id' => $number,
			'live_headline'   => $text,
			'article_count'   => $number,
			'published_at'    => array( 'type' => array( 'string', 'null' ) ),
			'articles'        => InputFields::describe_list(
				array(
					'id'       => $number,
					'headline' => $text,
					'status'   => $text,
				)
			),
		);
	}

	/**
	 * A package with its articles.
	 *
	 * @param array<string, mixed> $row The package.
	 * @return array<string, mixed>
	 */
	public function describe( array $row ): array {
		$ids      = $this->articles->find_articles( $row['id'] );
		$articles = array();
		_prime_post_caches( $ids, false, false );
		foreach ( $ids as $id ) {
			$post = get_post( $id );
			if ( $post ) {
				$articles[] = array(
					'id'       => $id,
					'headline' => $post->post_title,
					'status'   => $post->post_status,
				);
			}
		}
		return array( 'articles' => $articles ) + $this->describe_for_list( $row, count( $articles ) );
	}

	/**
	 * A package without its articles.
	 *
	 * @param array<string, mixed> $row   The package.
	 * @param int                  $count How many articles it has.
	 * @return array<string, mixed>
	 */
	public function describe_for_list( array $row, int $count ): array {
		$cover = $row['cover_id'] ? wp_get_attachment_image_url( $row['cover_id'], 'medium' ) : '';
		return array(
			'id'              => $row['id'],
			'version'         => $row['lock_version'],
			'title'           => $row['title'],
			'slug'            => $row['slug'],
			'introduction'    => $row['introduction'],
			'url'             => $this->pages->get_url( 'coverage', $row['slug'] ),
			'cover_id'        => $row['cover_id'],
			'cover_url'       => $cover ? $cover : '',
			'status'          => $row['status'],
			'live_article_id' => $row['live_article_id'],
			'live_headline'   => $row['live_article_id'] ? get_the_title( $row['live_article_id'] ) : '',
			'article_count'   => $count,
			'published_at'    => $row['published_at'],
		);
	}
}
