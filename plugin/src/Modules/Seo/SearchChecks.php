<?php
/**
 * What helps an article to be found.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

use Pressylo\Modules\Articles\ArticleRecords;
use Pressylo\Modules\Articles\StoryFormat;
use Pressylo\Modules\Authors\ArticleBylineRepository;
use Pressylo\Modules\Taxonomy\Terms;
use Pressylo\Platform\Data\Database;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only what a person must do, or what a rule can repair with one click. What
 * the system does by itself never becomes a task. No points and no counting of
 * words for search engines.
 */
final class SearchChecks {

	private const LONGEST_TITLE = 110;
	private const LEAST_WORDS   = 80;
	private const LINK_WORDS    = 400;
	private const SHORT_TITLE   = 20;
	private const IMAGE_WIDTH   = 1200;
	/**
	 * How far back the same headline is looked for.
	 */
	private const NEAR_ARTICLES = 5000;

	/**
	 * Days without a date, in English and Bangla.
	 */
	private const LOOSE_DAYS = '/(?<![\\p{L}\\p{M}])(?:yesterday|tomorrow|today|last night|গতকাল|আগামীকাল|আজ|গতরাতে|গত রাতে)(?![\\p{L}\\p{M}])/iu';

	/**
	 * What is needed.
	 *
	 * @param Database                $database Finds equal headlines.
	 * @param PageDescriber           $pages    Automatic values.
	 * @param ArticleBylineRepository $bylines  Who wrote what.
	 * @param ArticleRecords          $records  Rows of articles.
	 * @param CheckedLinkRepository   $links    Links that were tried.
	 * @param ArticleData             $data     Data for machines.
	 */
	public function __construct(
		private readonly Database $database,
		private readonly PageDescriber $pages,
		private readonly ArticleBylineRepository $bylines,
		private readonly ArticleRecords $records,
		private readonly CheckedLinkRepository $links,
		private readonly ArticleData $data,
	) {
	}

	/**
	 * All questions.
	 *
	 * @return list<SearchCheck>
	 */
	public function get_all(): array {
		$checks = array(
			new SearchCheck( 'headline', __( 'Headline', 'pressylo' ), 'person', $this->check_headline( ... ) ),
			new SearchCheck( 'double_headline', __( 'Same headline twice', 'pressylo' ), 'person', $this->check_double_headline( ... ) ),
			new SearchCheck( 'description', __( 'Description', 'pressylo' ), 'ai', $this->check_description( ... ) ),
			new SearchCheck( 'image', __( 'Main picture', 'pressylo' ), 'person', self::check_image( ... ) ),
			new SearchCheck( 'image_words', __( 'Descriptions of pictures', 'pressylo' ), 'ai', self::check_image_words( ... ) ),
			new SearchCheck( 'author', __( 'Author', 'pressylo' ), 'person', $this->check_author( ... ) ),
			new SearchCheck( 'section', __( 'Section', 'pressylo' ), 'person', self::check_section( ... ) ),
			new SearchCheck( 'topics', __( 'Topics', 'pressylo' ), 'ai', self::check_topics( ... ) ),
			new SearchCheck( 'key_points', __( 'Key points', 'pressylo' ), 'ai', self::check_key_points( ... ) ),
			new SearchCheck( 'length', __( 'Length of the text', 'pressylo' ), 'person', self::check_length( ... ) ),
			new SearchCheck( 'headings', __( 'Order of headings', 'pressylo' ), 'rule', self::check_headings( ... ) ),
			new SearchCheck( 'links', __( 'Links to older stories', 'pressylo' ), 'ai', self::check_links( ... ) ),
			new SearchCheck( 'broken_links', __( 'Links that lead nowhere', 'pressylo' ), 'person', $this->check_broken_links( ... ) ),
			new SearchCheck( 'days', __( 'Days in words', 'pressylo' ), 'person', self::check_days( ... ) ),
			new SearchCheck( 'format', __( 'Facts of the format', 'pressylo' ), 'person', self::check_format( ... ) ),
			new SearchCheck( 'data', __( 'Data for machines', 'pressylo' ), 'person', $this->check_data( ... ) ),
			new SearchCheck( 'visibility', __( 'Visible in search', 'pressylo' ), 'person', self::check_visibility( ... ) ),
		);
		/**
		 * Questions about articles for search engines.
		 *
		 * @since 1.0.0
		 *
		 * @param list<SearchCheck> $checks All questions.
		 */
		$changed = apply_filters( 'pressylo_search_checks', $checks );
		return is_array( $changed ) ? array_values( array_filter( $changed, static fn( mixed $check ): bool => $check instanceof SearchCheck ) ) : $checks;
	}

	/**
	 * What is wrong with an article.
	 *
	 * @param WP_Post $post The article.
	 * @return list<array{key: string, label: string, text: string, repaired_by: string}>
	 */
	public function find_problems( WP_Post $post ): array {
		$row      = $this->records->get( $post );
		$problems = array();
		foreach ( null === $row['retracted_at'] ? $this->get_all() : array() as $check ) {
			$text = ( $check->find_problem )( $post, $row );
			if ( '' !== $text ) {
				$problems[] = array(
					'key'         => $check->key,
					'label'       => $check->label,
					'text'        => $text,
					'repaired_by' => $check->repaired_by,
				);
			}
		}
		return $problems;
	}

	/**
	 * Whether there is one, not too long, and whether an own title for search engines says enough.
	 *
	 * @param WP_Post              $post The article.
	 * @param array<string, mixed> $row  Its row.
	 */
	private function check_headline( WP_Post $post, array $row ): string {
		$title = $this->pages->preview( $post )['title'];
		if ( '' === $title ) {
			return __( 'Write a headline.', 'pressylo' );
		}
		$own = trim( (string) ( $row['search_settings']['title'] ?? '' ) );
		if ( '' !== $own && mb_strlen( $own ) < self::SHORT_TITLE ) {
			return __( 'The title for search engines says too little. Name who and what, or leave it empty.', 'pressylo' );
		}
		/* translators: %d: number of letters. */
		return mb_strlen( $title ) > self::LONGEST_TITLE ? sprintf( __( 'Search engines cut a headline after about %d letters. Write a shorter title for them.', 'pressylo' ), self::LONGEST_TITLE ) : '';
	}

	/**
	 * Whether a newer or older article is called the same.
	 *
	 * @param WP_Post $post The article.
	 */
	private function check_double_headline( WP_Post $post ): string {
		global $wpdb;
		$title = trim( $post->post_title );
		$id    = '' === $title ? null : $this->database->select_value( "SELECT ID FROM %i WHERE ID > %d AND ID < %d AND ID <> %d AND post_type = 'post' AND post_status = 'publish' AND post_title = %s LIMIT 1", array( $wpdb->posts, $post->ID - self::NEAR_ARTICLES, $post->ID + self::NEAR_ARTICLES, $post->ID, $title ) );
		return $id ? __( 'Another article has the same headline. Say what is new in this one.', 'pressylo' ) : '';
	}

	/**
	 * Whether the automatic description says something.
	 *
	 * @param WP_Post $post The article.
	 */
	private function check_description( WP_Post $post ): string {
		return mb_strlen( $this->pages->preview( $post )['description'] ) < 40 ? __( 'Write one or two sentences below the headline. They are shown in search results.', 'pressylo' ) : '';
	}

	/**
	 * Whether there is a picture that is large enough.
	 *
	 * @param WP_Post $post The article.
	 */
	private static function check_image( WP_Post $post ): string {
		$image_id = (int) get_post_thumbnail_id( $post );
		if ( ! $image_id ) {
			return __( 'Choose a main picture. Without one, Google shows the article less often.', 'pressylo' );
		}
		$facts = wp_get_attachment_metadata( $image_id );
		/* translators: %d: number of pixels. */
		return is_array( $facts ) && ! empty( $facts['width'] ) && $facts['width'] < self::IMAGE_WIDTH ? sprintf( __( 'The main picture is too small for large previews. It should be at least %d pixels wide.', 'pressylo' ), self::IMAGE_WIDTH ) : '';
	}

	/**
	 * Whether pictures are described for people who cannot see them.
	 *
	 * @param WP_Post $post The article.
	 */
	private static function check_image_words( WP_Post $post ): string {
		preg_match_all( '/<img[^>]+wp-image-\\d+[^>]*>/i', $post->post_content, $found );
		$missing  = count( array_filter( $found[0], static fn( string $tag ): bool => 1 !== preg_match( '/\\salt="[^"]+"/i', $tag ) ) );
		$image_id = (int) get_post_thumbnail_id( $post );
		$missing += $image_id && '' === trim( (string) get_post_meta( $image_id, '_wp_attachment_image_alt', true ) ) ? 1 : 0;
		/* translators: %d: number of pictures. */
		return $missing ? sprintf( _n( '%d picture has no description. Say what can be seen on it.', '%d pictures have no description. Say what can be seen on them.', $missing, 'pressylo' ), $missing ) : '';
	}

	/**
	 * Whether readers learn who wrote it.
	 *
	 * @param WP_Post              $post The article.
	 * @param array<string, mixed> $row  Its row.
	 */
	private function check_author( WP_Post $post, array $row ): string {
		return $row['is_sponsored'] || ( $this->bylines->get_for( array( $post->ID ) )[ $post->ID ] ?? array() ) ? '' : __( 'Add an author. Google News wants to know who wrote an article.', 'pressylo' );
	}

	/**
	 * Whether it lies in a real section.
	 *
	 * @param WP_Post $post The article.
	 */
	private static function check_section( WP_Post $post ): string {
		return get_the_terms( $post, Terms::SECTION ) ? '' : __( 'Choose a section.', 'pressylo' );
	}

	/**
	 * Whether readers find it on the page of a topic.
	 *
	 * @param WP_Post $post The article.
	 */
	private static function check_topics( WP_Post $post ): string {
		return get_the_terms( $post, Terms::TOPIC ) ? '' : __( 'Choose topics, so readers find it with other articles about the same thing.', 'pressylo' );
	}

	/**
	 * Whether a long text begins with the most important facts.
	 *
	 * @param WP_Post              $post The article.
	 * @param array<string, mixed> $row  Its row.
	 */
	private static function check_key_points( WP_Post $post, array $row ): string {
		return $row['word_count'] >= self::LINK_WORDS && StoryFormat::Standard->value === $row['story_format'] && ! str_contains( $post->post_content, '<!-- wp:pressylo/key-points' ) ? __( 'Add the box "Key points" to this long text, for readers in a hurry.', 'pressylo' ) : '';
	}

	/**
	 * Whether there is enough to read.
	 *
	 * @param WP_Post              $post The article.
	 * @param array<string, mixed> $row  Its row.
	 */
	private static function check_length( WP_Post $post, array $row ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed -- Every check gets both.
		$is_short = in_array( $row['story_format'], array( StoryFormat::LiveBlog->value, StoryFormat::Video->value, StoryFormat::Audio->value, StoryFormat::Gallery->value, StoryFormat::Breaking->value ), true );
		return ! $is_short && $row['word_count'] < self::LEAST_WORDS ? __( 'The text is very short. Say who, what, when, where and why.', 'pressylo' ) : '';
	}

	/**
	 * Whether no level of headings is left out.
	 *
	 * @param WP_Post $post The article.
	 */
	private static function check_headings( WP_Post $post ): string {
		$changed = 0;
		HeadingOrder::repair( $post->post_content, $changed );
		return $changed ? __( 'Headings are in the wrong order. "Repair" puts them right.', 'pressylo' ) : '';
	}

	/**
	 * Whether a long text leads to older stories.
	 *
	 * @param WP_Post              $post The article.
	 * @param array<string, mixed> $row  Its row.
	 */
	private static function check_links( WP_Post $post, array $row ): string {
		return $row['word_count'] >= self::LINK_WORDS && ! str_contains( $post->post_content, 'href="' . home_url( '/' ) ) && ! str_contains( $post->post_content, 'href="/' ) ? __( 'Link to an older story of this newspaper, so readers find the background.', 'pressylo' ) : '';
	}

	/**
	 * Whether every link still leads somewhere.
	 *
	 * @param WP_Post $post The article.
	 */
	private function check_broken_links( WP_Post $post ): string {
		$broken = $this->links->find_broken( LinkChecker::find_links( $post->post_content ) );
		/* translators: %s: address of a page. */
		return $broken ? sprintf( __( 'This link leads nowhere: %s. Choose another one, or take it away.', 'pressylo' ), implode( ', ', array_slice( $broken, 0, 3 ) ) ) : '';
	}

	/**
	 * Whether machines get complete data. Before publishing there is no date yet.
	 *
	 * @param WP_Post $post The article.
	 */
	private function check_data( WP_Post $post ): string {
		$page = 'publish' === $post->post_status ? $this->pages->describe_article( $post ) : null;
		return $page && $page->article ? DataMistakes::find( $this->data->describe( $page ) ) : '';
	}

	/**
	 * Whether a reader understands next year which day is meant.
	 *
	 * @param WP_Post $post The article.
	 */
	private static function check_days( WP_Post $post ): string {
		$text = PageDescriber::read_text( strip_shortcodes( $post->post_content ) );
		/* translators: %s: a word such as "yesterday". */
		return 1 === preg_match( self::LOOSE_DAYS, $text, $found ) && 1 !== preg_match( '/\\p{Nd}/u', $text ) ? sprintf( __( 'The text says "%s", but no date. Add the date, so it stays clear later.', 'pressylo' ), $found[0] ) : '';
	}

	/**
	 * Whether a review has stars and a fact check has a result.
	 *
	 * @param WP_Post              $post The article.
	 * @param array<string, mixed> $row  Its row.
	 */
	private static function check_format( WP_Post $post, array $row ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed -- Every check gets both.
		$fields = is_array( $row['format_fields'] ) ? $row['format_fields'] : array();
		return match ( true ) {
			StoryFormat::Review->value === $row['story_format'] && empty( $fields['reviewed_item'] ) => __( 'Say what is reviewed.', 'pressylo' ),
			StoryFormat::FactCheck->value === $row['story_format'] && ( empty( $fields['claim'] ) || empty( $fields['verdict'] ) ) => __( 'Say what was claimed and what the result is.', 'pressylo' ),
			default => '',
		};
	}

	/**
	 * Whether somebody has hidden it.
	 *
	 * @param WP_Post              $post The article.
	 * @param array<string, mixed> $row  Its row.
	 */
	private static function check_visibility( WP_Post $post, array $row ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed -- Every check gets both.
		$search = is_array( $row['search_settings'] ) ? $row['search_settings'] : array();
		return match ( true ) {
			! empty( $search['is_hidden'] ) => __( 'This article is hidden from search engines.', 'pressylo' ),
			'none' === ( $search['excerpt_rule'] ?? '' ) => __( 'Search engines may show no text of this article. It also disappears from AI answers.', 'pressylo' ),
			default => '',
		};
	}
}
