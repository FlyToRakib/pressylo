<?php
/**
 * Rows of articles, each read once for a request.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

use Pressylo\Platform\Access\AccessScope;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every post is an article. One without a row, from before Pressylo, gets start
 * values, so nothing is ever missing.
 */
final class ArticleRecords {

	/**
	 * What was read.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	private array $rows = array();

	/**
	 * What is needed.
	 *
	 * @param ArticleDetailsRepository $details The table.
	 */
	public function __construct( private readonly ArticleDetailsRepository $details ) {
	}

	/**
	 * Row of an article.
	 *
	 * @param WP_Post $post A post.
	 * @return array<string, mixed>
	 */
	public function get( WP_Post $post ): array {
		if ( ! isset( $this->rows[ $post->ID ] ) ) {
			$this->prime( array( $post->ID ) );
		}
		return $this->rows[ $post->ID ] ?? array( 'id' => $post->ID ) + self::describe_copies( $post, ArticleStage::Writing, 0 ) + self::get_start_values();
	}

	/**
	 * Reads many at once, for lists.
	 *
	 * @param list<int> $ids Articles.
	 */
	public function prime( array $ids ): void {
		$missing = array_values( array_diff( $ids, array_keys( $this->rows ) ) );
		if ( $missing ) {
			$this->rows += $this->details->find_many( $missing, AccessScope::everything() );
		}
	}

	/**
	 * Forgets a row that was changed.
	 *
	 * @param int $id The article.
	 */
	public function forget( int $id ): void {
		unset( $this->rows[ $id ] );
	}

	/**
	 * Columns that are copies of what WordPress knows.
	 *
	 * @param WP_Post      $post            A post.
	 * @param ArticleStage $stage           The stage until now.
	 * @param int          $main_section_id The main section until now.
	 * @return array<string, mixed>
	 */
	public static function describe_copies( WP_Post $post, ArticleStage $stage, int $main_section_id ): array {
		$sections = wp_get_post_categories( $post->ID );
		$sections = is_array( $sections ) ? $sections : array();
		$has_date = '0000-00-00 00:00:00' !== $post->post_date_gmt && in_array( $post->post_status, array( 'publish', 'future', 'private' ), true );
		return array(
			'post_status'     => $post->post_status,
			'published_at'    => $has_date ? $post->post_date_gmt : null,
			'author_id'       => (int) $post->post_author,
			'stage'           => ArticleStage::follow( $post->post_status, $stage )->value,
			'main_section_id' => in_array( $main_section_id, $sections, true ) ? $main_section_id : (int) ( $sections[0] ?? 0 ),
			'word_count'      => ArticleText::count_words( ArticleText::strip( $post->post_content ) ),
			'updated_at'      => '0000-00-00 00:00:00' === $post->post_modified_gmt ? gmdate( 'Y-m-d H:i:s' ) : $post->post_modified_gmt,
		);
	}

	/**
	 * A new article before somebody has chosen anything.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_start_values(): array {
		return array(
			'story_format'      => StoryFormat::Standard->value,
			'desk_id'           => 0,
			'priority'          => 0,
			'due_at'            => null,
			'embargo_until'     => null,
			'expires_at'        => null,
			'expiry_action'     => ExpiryAction::Unlist->value,
			'is_breaking'       => false,
			'is_exclusive'      => false,
			'is_sponsored'      => false,
			'sponsor_id'        => 0,
			'ad_mode'           => AdMode::All->value,
			'has_paid_links'    => false,
			'lead_media'        => array(),
			'format_fields'     => array(),
			'search_settings'   => array(),
			'related_ids'       => array(),
			'place_name'        => '',
			'kicker'            => '',
			'dateline'          => '',
			'language'          => '',
			'source_name'       => '',
			'front_headline'    => '',
			'social_headline'   => '',
			'label'             => '',
			'push_mode'         => 'auto',
			'push_text'         => '',
			'ai_use'            => 'none',
			'ai_fields'         => array(),
			'needs_review'      => false,
			'review_limits'     => '',
			'reviewed_by'       => 0,
			'reviewed_at'       => null,
			'updated_public_at' => null,
			'retracted_at'      => null,
			'lock_version'      => 1,
		);
	}
}
