<?php
/**
 * A ready newspaper to look at.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\FrontPage;

use Pressylo\Modules\Articles\ArticleDetailsRepository;
use Pressylo\Modules\Articles\ArticleRecords;
use Pressylo\Modules\Authors\ArticleBylineRepository;
use Pressylo\Modules\Authors\AuthorProfileRepository;
use Pressylo\Modules\Authors\AuthorProfiles;
use Pressylo\Modules\MediaLibrary\MediaDetailsRepository;
use Pressylo\Modules\Taxonomy\Terms;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Cache\PreparedLists;
use RuntimeException;
use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Invented articles in all formats with our own pictures. Everything is
 * marked, so one click removes exactly this and nothing else.
 */
final class SampleNewspaper {

	/**
	 * Mark on articles, pictures, sections and topics.
	 */
	public const MARK = 'pressylo_sample';

	private const OPTION = 'pressylo_sample_newspaper';

	/**
	 * What the files contain, once it was read.
	 *
	 * @var array<string, mixed>|null
	 */
	private ?array $content = null;

	/**
	 * What is needed.
	 *
	 * @param ArticleDetailsRepository $details  Rows of articles.
	 * @param ArticleRecords           $records  Rows that were read.
	 * @param ArticleBylineRepository  $bylines  Who wrote it.
	 * @param AuthorProfiles           $authors  Makes the authors.
	 * @param AuthorProfileRepository  $profiles All authors.
	 * @param MediaDetailsRepository   $media    Credits of pictures.
	 * @param PreparedLists            $lists    Lists change.
	 */
	public function __construct(
		private readonly ArticleDetailsRepository $details,
		private readonly ArticleRecords $records,
		private readonly ArticleBylineRepository $bylines,
		private readonly AuthorProfiles $authors,
		private readonly AuthorProfileRepository $profiles,
		private readonly MediaDetailsRepository $media,
		private readonly PreparedLists $lists,
	) {
	}

	/**
	 * Keeps the articles away from search engines.
	 */
	public static function register(): void {
		add_filter(
			'wp_robots',
			static fn( array $robots ): array => is_singular( 'post' ) && get_post_meta( get_queried_object_id(), self::MARK, true ) ? array(
				'noindex'  => true,
				'nofollow' => true,
			) + $robots : $robots
		);
	}

	/**
	 * What happens with it now.
	 *
	 * @return array{state: string, done: int, total: int, article_count: int}
	 */
	public function describe(): array {
		$stored = get_option( self::OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();
		return array(
			'state'         => (string) ( $stored['state'] ?? 'none' ),
			'done'          => (int) ( $stored['done'] ?? 0 ),
			'total'         => count( $this->read()['articles'] ),
			'article_count' => (int) ( wp_count_posts()->publish ?? 0 ),
		);
	}

	/**
	 * Remembers what happens now.
	 *
	 * @param string $state "adding", "ready", "removing" or "none".
	 * @param int    $done  Finished articles.
	 */
	public function set_state( string $state, int $done = 0 ): void {
		update_option(
			self::OPTION,
			array(
				'state' => $state,
				'done'  => $done,
			),
			false
		);
	}

	/**
	 * How many articles it has.
	 */
	public function count_articles(): int {
		return count( $this->read()['articles'] );
	}

	/**
	 * Adds one article with everything it needs. Once more does no harm.
	 *
	 * @param int $number Its place in the file, from 0.
	 * @throws RuntimeException When WordPress refuses it.
	 */
	public function add_article( int $number ): void {
		$content = $this->read();
		$article = $content['articles'][ $number ] ?? null;
		if ( ! $article || $this->find_marked( "article-{$number}" ) ) {
			return;
		}
		$language = str_starts_with( get_locale(), 'bn' ) ? 'bn' : 'en';
		$section  = $this->add_section( $article['section'], $language );
		$topics   = array_values( array_filter( array_map( fn( string $topic ): int => $this->add_term( Terms::TOPIC, "topic-{$topic}", $content['topics'][ $topic ][ $language ], $topic ), $article['topics'] ) ) );
		$image_id = $this->add_picture( $article['picture'], 'picture', $language );
		$moment   = time() - $article['minutes'] * MINUTE_IN_SECONDS;
		$id       = wp_insert_post(
			wp_slash(
				array(
					'post_type'      => 'post',
					'post_status'    => 'publish',
					'post_title'     => $article['headline'][ $language ],
					'post_excerpt'   => $article['intro'][ $language ],
					'post_content'   => $this->write_text( $article, $language ),
					'post_category'  => array( $section ),
					'post_author'    => $this->find_owner(),
					'post_date_gmt'  => gmdate( 'Y-m-d H:i:s', $moment ),
					'post_date'      => (string) wp_date( 'Y-m-d H:i:s', $moment ),
					'comment_status' => 'closed',
					'meta_input'     => array(
						self::MARK      => "article-{$number}",
						'_thumbnail_id' => $image_id,
					),
				)
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			throw new RuntimeException( esc_html( $id->get_error_message() ) );
		}
		wp_set_object_terms( $id, $topics, Terms::TOPIC );
		$gallery = array_values( array_filter( array_map( fn( string $picture ): int => $this->add_picture( $picture, 'picture', $language ), $article['gallery'] ?? array() ) ) );
		$row     = $this->details->find( $id, AccessScope::everything() );
		$this->details->update(
			$id,
			array(
				'story_format'    => $article['format'],
				'is_sponsored'    => 'sponsored' === $article['format'],
				'main_section_id' => $section,
				'priority'        => $article['priority'] ?? 0,
				'kicker'          => $article['kicker'][ $language ] ?? '',
				'format_fields'   => $article['fields'][ $language ] ?? array(),
				'lead_media'      => $gallery ? array(
					'kind'           => 'gallery',
					'attachment_ids' => $gallery,
				) : array(),
			),
			(int) ( $row['lock_version'] ?? 1 )
		);
		$this->records->forget( $id );
		$this->bylines->save(
			$id,
			array(
				array(
					'author_profile_id' => $this->add_author( $article['author'], $language ),
					'credit_role'       => 'reporter',
				),
			)
		);
		/**
		 * An article of the sample newspaper was added. Modules add what belongs to its format.
		 *
		 * @since 1.0.0
		 *
		 * @param int    $id       The article.
		 * @param string $format   Its format.
		 * @param string $language "bn" or "en".
		 */
		do_action( 'pressylo_sample_article_added', $id, $article['format'], $language );
		$this->lists->mark_as_old();
	}

	/**
	 * Removes some articles, then everything else that was added.
	 *
	 * @param int $most Most articles in one turn.
	 * @return int How many were removed. 0 when nothing is left.
	 */
	public function remove( int $most ): int {
		$ids = $this->list_marked( 'post', $most );
		foreach ( $ids as $id ) {
			wp_delete_post( $id, true );
		}
		if ( $ids ) {
			return count( $ids );
		}
		$pictures = $this->list_marked( 'attachment', $most );
		foreach ( $pictures as $id ) {
			wp_delete_attachment( $id, true );
		}
		if ( $pictures ) {
			return count( $pictures );
		}
		$this->remove_terms();
		foreach ( $this->read()['authors'] as $author ) {
			$row = $this->profiles->find_by_slug( "sample-{$author['slug']}" );
			// Somebody may have used the profile for a real article meanwhile.
			if ( $row && 0 === ( $this->bylines->count_articles( array( $row['id'] ) )[ $row['id'] ] ?? 0 ) ) {
				$this->profiles->delete( $row['id'] );
			}
		}
		$this->lists->mark_as_old();
		return 0;
	}

	/**
	 * Removes sections and topics that were added and are empty.
	 */
	private function remove_terms(): void {
		$terms = get_terms(
			array(
				'taxonomy'   => array( Terms::SECTION, Terms::TOPIC ),
				'hide_empty' => false,
				'meta_key'   => self::MARK, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Once, when somebody removes the samples.
				'orderby'    => 'term_id',
				'order'      => 'DESC',
			)
		);
		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			if ( $term instanceof WP_Term && '' !== $term->taxonomy && 0 === $term->count && (int) get_option( 'default_category' ) !== $term->term_id && ! get_term_children( $term->term_id, $term->taxonomy ) ) {
				wp_delete_term( $term->term_id, $term->taxonomy );
			}
		}
	}

	/**
	 * What the file contains.
	 *
	 * @return array<string, mixed>
	 */
	private function read(): array {
		return $this->content ??= (array) wp_json_file_decode( dirname( PRESSYLO_FILE ) . '/samples/newspaper.json', array( 'associative' => true ) );
	}

	/**
	 * Section with the one above it. One that exists already is used.
	 *
	 * @param string $key      Its name in the file, e.g. "sports/cricket".
	 * @param string $language "en" or "bn".
	 */
	private function add_section( string $key, string $language ): int {
		$parent_id = 0;
		$path      = '';
		foreach ( explode( '/', $key ) as $part ) {
			$path      = '' === $path ? $part : "{$path}/{$part}";
			$parent_id = $this->add_term( Terms::SECTION, "section-{$path}", $this->read()['sections'][ $path ][ $language ], $part, $parent_id );
		}
		return $parent_id;
	}

	/**
	 * Section or topic. One that exists already is used and never removed.
	 *
	 * @param string $taxonomy  Which kind.
	 * @param string $mark      Its mark.
	 * @param string $name      Its name.
	 * @param string $slug      Its address.
	 * @param int    $parent_id Section above it.
	 */
	private function add_term( string $taxonomy, string $mark, string $name, string $slug, int $parent_id = 0 ): int {
		$found = term_exists( $slug, $taxonomy, Terms::SECTION === $taxonomy ? $parent_id : null );
		if ( is_array( $found ) ) {
			return (int) $found['term_id'];
		}
		$made = wp_insert_term(
			$name,
			$taxonomy,
			array(
				'slug'   => $slug,
				'parent' => max( 0, $parent_id ),
			)
		);
		if ( is_wp_error( $made ) ) {
			$old = $made->get_error_data( 'term_exists' );
			return is_numeric( $old ) ? (int) $old : 0;
		}
		add_term_meta( $made['term_id'], self::MARK, $mark, true );
		return (int) $made['term_id'];
	}

	/**
	 * Puts a picture into the media library.
	 *
	 * @param string $name     Name of the file.
	 * @param string $kind     "picture" or "portrait".
	 * @param string $language "en" or "bn".
	 */
	private function add_picture( string $name, string $kind, string $language ): int {
		$mark = "{$kind}-{$name}";
		$old  = $this->find_marked( $mark, 'attachment' );
		if ( $old ) {
			return $old;
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$source = dirname( PRESSYLO_FILE ) . "/samples/{$mark}.jpg";
		$bytes  = is_readable( $source ) ? file_get_contents( $source ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A file of this plugin.
		$file   = is_string( $bytes ) ? wp_upload_bits( "{$mark}.jpg", null, $bytes ) : array();
		if ( ! empty( $file['error'] ) || empty( $file['file'] ) ) {
			return 0;
		}
		$title = $this->read()['pictures'][ $name ][ $language ] ?? '';
		$id    = wp_insert_attachment(
			array(
				'post_mime_type' => 'image/jpeg',
				'post_title'     => '' === $title ? $mark : $title,
				'post_status'    => 'inherit',
				'meta_input'     => array(
					self::MARK                 => $mark,
					'_wp_attachment_image_alt' => $title,
				),
			),
			$file['file']
		);
		if ( ! $id ) {
			return 0;
		}
		wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file['file'] ) );
		$this->media->save( $id, array( 'credit' => 'bn' === $language ? 'অলংকরণ: Pressylo' : 'Illustration: Pressylo' ) );
		return $id;
	}

	/**
	 * Profile of an invented author.
	 *
	 * @param int    $number   Place in the file.
	 * @param string $language "en" or "bn".
	 */
	private function add_author( int $number, string $language ): int {
		$author = $this->read()['authors'][ $number ];
		$row    = $this->profiles->find_by_slug( "sample-{$author['slug']}" );
		if ( $row ) {
			return $row['id'];
		}
		return $this->authors->save(
			array(
				'display_name' => $author['name'][ $language ],
				'slug'         => "sample-{$author['slug']}",
				'job_title'    => $author['job_title'][ $language ],
				'biography'    => $author['biography'][ $language ],
				'photo_id'     => $this->add_picture( (string) $number, 'portrait', $language ),
			),
			0
		)[0]['id'];
	}

	/**
	 * Text of an article as blocks. The last line says that it is invented.
	 *
	 * @param array<string, mixed> $article  From the file.
	 * @param string               $language "en" or "bn".
	 */
	private function write_text( array $article, string $language ): string {
		$content = $this->read();
		$blocks  = array( ...( $article['text'][ $language ] ?? array() ), ...$content['texts'][ $article['text_key'] ?? 'common' ][ $language ], array( 'p', $content['notice'][ $language ] ) );
		$html    = '';
		foreach ( $blocks as $block ) {
			$words = esc_html( $block[1] );
			$html .= match ( $block[0] ) {
				'h2'    => "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">{$words}</h2>\n<!-- /wp:heading -->\n\n",
				'quote' => "<!-- wp:quote -->\n<blockquote class=\"wp-block-quote\"><!-- wp:paragraph -->\n<p>{$words}</p>\n<!-- /wp:paragraph --><cite>" . esc_html( $block[2] ) . "</cite></blockquote>\n<!-- /wp:quote -->\n\n",
				default => "<!-- wp:paragraph -->\n<p>{$words}</p>\n<!-- /wp:paragraph -->\n\n",
			};
		}
		return trim( $html );
	}

	/**
	 * An administrator, because each post of WordPress needs somebody.
	 */
	private function find_owner(): int {
		$ids = get_users(
			array(
				'role'    => 'administrator',
				'number'  => 1,
				'orderby' => 'ID',
				'fields'  => 'ID',
			)
		);
		return (int) ( $ids[0] ?? 1 );
	}

	/**
	 * Something with a certain mark.
	 *
	 * @param string $mark The mark.
	 * @param string $type Kind of post.
	 * @return int 0 when there is none.
	 */
	private function find_marked( string $mark, string $type = 'post' ): int {
		return $this->list_marked( $type, 1, $mark )[0] ?? 0;
	}

	/**
	 * Everything of a kind that was added.
	 *
	 * @param string $type Kind of post.
	 * @param int    $most Most of them.
	 * @param string $mark Only this one. Empty for all.
	 * @return list<int>
	 */
	private function list_marked( string $type, int $most, string $mark = '' ): array {
		// phpcs:disable WordPress.DB.SlowDBQuery -- Only while samples are added or removed.
		$ids = get_posts(
			array(
				'post_type'   => $type,
				'post_status' => 'any',
				'numberposts' => $most,
				'fields'      => 'ids',
				'meta_key'    => self::MARK,
			) + ( '' === $mark ? array() : array( 'meta_value' => $mark ) )
		);
		// phpcs:enable
		return array_values( array_map( intval( ... ), $ids ) );
	}
}
