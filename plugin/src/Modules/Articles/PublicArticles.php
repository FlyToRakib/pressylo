<?php
/**
 * Articles as readers see them.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

use Pressylo\Modules\Authors\PublicAuthors;
use Pressylo\Modules\MediaLibrary\MediaDetailsRepository;
use Pressylo\Modules\Taxonomy\Terms;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Data\Moment;
use WP_Post;
use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads everything for a list together, so a card never needs a query.
 */
final class PublicArticles {

	/**
	 * Words that a person reads in one minute.
	 */
	private const WORDS_PER_MINUTE = 200;

	/**
	 * Formats whose name stands on the card. Others look like normal news.
	 */
	private const LABELLED = array( StoryFormat::LiveBlog, StoryFormat::Video, StoryFormat::Audio, StoryFormat::Gallery, StoryFormat::Opinion, StoryFormat::Editorial, StoryFormat::Analysis, StoryFormat::Interview, StoryFormat::Review, StoryFormat::Explainer, StoryFormat::FactCheck, StoryFormat::PressRelease, StoryFormat::Sponsored );

	/**
	 * Bylines by article.
	 *
	 * @var array<int, list<array{author_profile_id: int, credit_role: string, display_name: string, slug: string, user_id: int}>>
	 */
	private array $bylines = array();

	/**
	 * Details of pictures by file.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	private array $pictures = array();

	/**
	 * What is needed.
	 *
	 * @param ArticleRecords         $records Rows of articles.
	 * @param PublicAuthors          $authors Names.
	 * @param MediaDetailsRepository $media   Credits and focal points.
	 */
	public function __construct(
		private readonly ArticleRecords $records,
		private readonly PublicAuthors $authors,
		private readonly MediaDetailsRepository $media,
	) {
	}

	/**
	 * Reads all parts of some articles.
	 *
	 * @param list<int> $ids Articles.
	 */
	public function prime( array $ids ): void {
		if ( ! $ids ) {
			return;
		}
		_prime_post_caches( $ids, true, true );
		$this->records->prime( $ids );
		$missing = array_values( array_diff( $ids, array_keys( $this->bylines ) ) );
		if ( $missing ) {
			$this->bylines += $this->authors->read_bylines( $missing ) + array_fill_keys( $missing, array() );
		}
		$pictures = array();
		foreach ( $ids as $id ) {
			$pictures[] = (int) get_post_thumbnail_id( $id );
		}
		$this->prime_pictures( array_values( array_filter( $pictures ) ) );
	}

	/**
	 * Reads credits and focal points of some pictures.
	 *
	 * @param list<int> $ids Files.
	 */
	public function prime_pictures( array $ids ): void {
		$missing = array_values( array_diff( array_unique( $ids ), array_keys( $this->pictures ) ) );
		if ( $missing ) {
			_prime_post_caches( $missing, false, true );
			$this->pictures += $this->media->find_by_attachments( $missing, AccessScope::everything() ) + array_fill_keys( $missing, array() );
		}
	}

	/**
	 * Keeps only those that readers may find in a list, in their order.
	 *
	 * @param list<int> $ids   Articles, perhaps from an old list.
	 * @param int       $limit Most of them.
	 * @return list<int>
	 */
	public function keep_listed( array $ids, int $limit = PHP_INT_MAX ): array {
		$this->prime( $ids );
		$listed = array_values( array_filter( $ids, $this->is_listed( ... ) ) );
		return array_slice( $listed, 0, $limit );
	}

	/**
	 * Whether readers may find it in a list.
	 *
	 * @param int $id The article.
	 */
	private function is_listed( int $id ): bool {
		$post = get_post( $id );
		return $post instanceof WP_Post && 'post' === $post->post_type && ArticleVisibility::is_listed( $post, $this->records->get( $post ) );
	}

	/**
	 * Everything about an article but its text.
	 *
	 * @param int $id The article.
	 * @return array<string, mixed>|null Null when the public may not see it.
	 */
	public function describe( int $id ): ?array {
		$post = get_post( $id );
		if ( ! $post instanceof WP_Post || 'post' !== $post->post_type ) {
			return null;
		}
		$this->prime( array( $id ) );
		$row = $this->records->get( $post );
		if ( ! ArticleVisibility::is_public( $post, $row ) && ! self::is_shown_as_preview( $id ) ) {
			return null;
		}
		$format    = StoryFormat::tryFrom( $row['story_format'] ) ?? StoryFormat::Standard;
		$published = (string) get_post_time( DATE_ATOM, true, $post );
		$updated   = $row['updated_public_at'] ? Moment::format( $row['updated_public_at'] ) : $published;
		$article   = array(
			'id'              => $id,
			'url'             => (string) get_permalink( $post ),
			'headline'        => get_the_title( $post ),
			'front_headline'  => '' === $row['front_headline'] ? get_the_title( $post ) : $row['front_headline'],
			'kicker'          => $row['kicker'],
			'standfirst'      => post_password_required( $post ) ? '' : trim( $post->post_excerpt ),
			'format'          => $format->value,
			'label'           => self::choose_label( $row, $format ),
			'is_live'         => false,
			'is_breaking'     => $row['is_breaking'],
			'is_exclusive'    => $row['is_exclusive'],
			'is_sponsored'    => $row['is_sponsored'],
			'is_retracted'    => null !== $row['retracted_at'],
			'sponsor'         => array(),
			'sponsor_id'      => $row['sponsor_id'],
			'section'         => self::describe_section( $row['main_section_id'] ),
			'published_at'    => $published,
			'updated_at'      => $updated > $published ? $updated : $published,
			'image_id'        => (int) get_post_thumbnail_id( $post ),
			'reading_minutes' => max( 1, (int) round( $row['word_count'] / self::WORDS_PER_MINUTE ) ),
			'word_count'      => $row['word_count'],
			'dateline'        => $row['dateline'],
			'language'        => $row['language'],
			'place'           => $row['place_name'],
			'source'          => $row['source_name'],
			'lead_media'      => $row['lead_media'] ? $row['lead_media'] : array(),
			'format_fields'   => $row['format_fields'] ? $row['format_fields'] : array(),
			'verdict'         => Verdict::tryFrom( (string) ( $row['format_fields']['verdict'] ?? '' ) )?->get_label() ?? '',
			'has_paid_links'  => $row['has_paid_links'] || str_contains( $post->post_content, ArticleDisplay::PAID_LINK ),
			'is_ai_labelled'  => 'written' === $row['ai_use'],
		);
		/**
		 * What themes know about an article.
		 *
		 * @since 1.0.0
		 *
		 * @param array<string, mixed> $article Everything but the text.
		 * @param array<string, mixed> $row     What the newsroom knows about it.
		 */
		$changed = apply_filters( 'pressylo_public_article', $article, $row );
		$article = is_array( $changed ) ? $changed : $article;
		unset( $article['sponsor_id'] );
		return $article;
	}

	/**
	 * Names of an article.
	 *
	 * @param int $id The article.
	 * @return list<array<string, mixed>>
	 */
	public function get_byline( int $id ): array {
		$this->prime( array( $id ) );
		return $this->authors->describe_bylines( $this->bylines[ $id ] ?? array() );
	}

	/**
	 * Who made a picture.
	 *
	 * @param int $image_id The file.
	 * @return array{credit: string, source: string, caption: string}
	 */
	public function get_image_credit( int $image_id ): array {
		$this->prime_pictures( array( $image_id ) );
		$row = $this->pictures[ $image_id ] ?? array();
		return array(
			'credit'  => (string) ( $row['credit'] ?? '' ),
			'source'  => (string) ( $row['source_name'] ?? '' ),
			'caption' => (string) wp_get_attachment_caption( $image_id ),
		);
	}

	/**
	 * Keeps the important part of a picture visible when it is cut.
	 *
	 * @param array<string, string> $attributes Of the picture.
	 * @param WP_Post               $picture    The file.
	 * @return array<string, string>
	 */
	public function add_focal_point( array $attributes, WP_Post $picture ): array {
		$row = $this->pictures[ $picture->ID ] ?? array();
		if ( $row && ( 50 !== $row['focal_x'] || 50 !== $row['focal_y'] ) ) {
			$attributes['style'] = ( empty( $attributes['style'] ) ? '' : rtrim( $attributes['style'], ';' ) . ';' ) . "object-position:{$row['focal_x']}% {$row['focal_y']}%";
		}
		return $attributes;
	}

	/**
	 * What a section is called and where it is.
	 *
	 * @param int $id The section. 0 for none.
	 * @return array{id: int, name: string, url: string}
	 */
	public static function describe_section( int $id ): array {
		$section = $id > 0 ? get_term( $id, Terms::SECTION ) : null;
		$url     = $section instanceof WP_Term ? get_term_link( $section ) : '';
		return array(
			'id'   => $section instanceof WP_Term ? $id : 0,
			'name' => $section instanceof WP_Term ? Terms::get_name( $section ) : '',
			'url'  => is_string( $url ) ? $url : '',
		);
	}

	/**
	 * The word above a headline.
	 *
	 * @param array<string, mixed> $row    The article.
	 * @param StoryFormat          $format Its format.
	 */
	private static function choose_label( array $row, StoryFormat $format ): string {
		return match ( true ) {
			$row['is_sponsored']                       => StoryFormat::Sponsored->get_label(),
			'' !== $row['label']                       => $row['label'],
			in_array( $format, self::LABELLED, true ) => $format->get_label(),
			$row['is_exclusive']                       => __( 'Exclusive', 'pressylo' ),
			default                                    => StoryFormat::get_own()[ $row['story_format'] ] ?? '',
		};
	}

	/**
	 * Whether somebody looks at this article before it is published. WordPress
	 * or a preview link has already checked the person.
	 *
	 * @param int $id The article.
	 */
	private static function is_shown_as_preview( int $id ): bool {
		return is_singular() && get_queried_object_id() === $id;
	}
}
