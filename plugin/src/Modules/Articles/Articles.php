<?php
/**
 * Finds and describes articles.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

use Pressylo\Modules\Authors\ArticleBylineRepository;
use Pressylo\Modules\Taxonomy\Terms;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Data\ListPage;
use Pressylo\Platform\Data\ListQuery;
use WP_Post;
use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For the lists and the editor. What somebody may not see is "not found".
 */
final class Articles {

	private const STATUSES = array( 'draft', 'pending', 'future', 'publish', 'private', 'trash' );

	/**
	 * What is needed.
	 *
	 * @param ArticleDetailsRepository $details Rows of articles.
	 * @param ArticleRecords           $records Rows that were read.
	 * @param ArticleAccess            $access  Who may do what.
	 * @param ArticleBylineRepository  $bylines Names of authors.
	 */
	public function __construct(
		private readonly ArticleDetailsRepository $details,
		private readonly ArticleRecords $records,
		private readonly ArticleAccess $access,
		private readonly ArticleBylineRepository $bylines,
	) {
	}

	/**
	 * An article that the person sees.
	 *
	 * @param int   $id    The article.
	 * @param Actor $actor Who is asking.
	 * @return array{WP_Post, array<string, mixed>}
	 * @throws ActionException When there is none.
	 */
	public function find( int $id, Actor $actor ): array {
		$post = get_post( $id );
		if ( ! $post instanceof WP_Post || 'post' !== $post->post_type || ! in_array( $post->post_status, self::STATUSES, true ) ) {
			throw ActionException::not_found();
		}
		$this->records->forget( $id );
		$row = $this->records->get( $post );
		if ( ! $this->access->get_visible_scope( $actor )->contains( ArticleAccess::get_record_scope( $row ) ) ) {
			throw ActionException::not_found();
		}
		return array( $post, $row );
	}

	/**
	 * An article that the person may change now.
	 *
	 * @param int   $id    The article.
	 * @param Actor $actor Who is asking.
	 * @return array{WP_Post, array<string, mixed>}
	 * @throws ActionException When there is none or it is not allowed.
	 */
	public function find_editable( int $id, Actor $actor ): array {
		$found = $this->find( $id, $actor );
		if ( ! $this->access->can_edit( $actor, $found[1] ) ) {
			throw ActionException::permission_denied();
		}
		return self::check_trash( $found );
	}

	/**
	 * An article in which the person may change these fields now. Whoever may
	 * change only a part of it waits until the writer has closed it.
	 *
	 * @param int                  $id    The article.
	 * @param array<string, mixed> $input Fields of ArticleFields.
	 * @param Actor                $actor Who is asking.
	 * @return array{WP_Post, array<string, mixed>}
	 * @throws ActionException When there is none or it is not allowed.
	 */
	public function find_changeable( int $id, array $input, Actor $actor ): array {
		$found = $this->find( $id, $actor );
		if ( ! $this->access->can_change( $actor, $found[1], $input ) ) {
			throw ActionException::permission_denied();
		}
		if ( ! $this->access->can_edit( $actor, $found[1] ) ) {
			require_once ABSPATH . 'wp-admin/includes/post.php';
			$writer = get_userdata( (int) wp_check_post_lock( $id ) );
			if ( $writer ) {
				/* translators: %s: name of a person. */
				throw new ActionException( 'is_locked', esc_html( sprintf( __( '%s is working on this article. Please try again later.', 'pressylo' ), $writer->display_name ) ), 409 );
			}
		}
		return self::check_trash( $found );
	}

	/**
	 * Nothing is changed in the trash.
	 *
	 * @param array{WP_Post, array<string, mixed>} $found The article.
	 * @return array{WP_Post, array<string, mixed>}
	 * @throws ActionException When it lies there.
	 */
	private static function check_trash( array $found ): array {
		if ( 'trash' === $found[0]->post_status ) {
			throw new ActionException( 'in_trash', esc_html__( 'This article is in the trash. Please restore it first.', 'pressylo' ), 409 );
		}
		return $found;
	}

	/**
	 * An article for which the person has a certain permission.
	 *
	 * @param int    $id         The article.
	 * @param string $permission E.g. "publish_articles".
	 * @param Actor  $actor      Who is asking.
	 * @return array{WP_Post, array<string, mixed>}
	 * @throws ActionException When there is none or it is not allowed.
	 */
	public function find_with( int $id, string $permission, Actor $actor ): array {
		$found = $this->find( $id, $actor );
		if ( ! $this->access->can( $actor, $permission, $found[1] ) ) {
			throw ActionException::permission_denied();
		}
		return $found;
	}

	/**
	 * One page of articles that the person sees.
	 *
	 * @param Actor     $actor Who is asking.
	 * @param ListQuery $query Filters and order.
	 */
	public function list( Actor $actor, ListQuery $query ): ListPage {
		return $this->details->list( $this->access->get_visible_scope( $actor ), $query );
	}

	/**
	 * Schema of describe_all().
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_list_fields(): array {
		$text   = array( 'type' => 'string' );
		$number = array( 'type' => 'integer' );
		$flag   = array( 'type' => 'boolean' );
		$moment = array( 'type' => array( 'string', 'null' ) );
		return array(
			'id'              => $number,
			'version'         => $number,
			'headline'        => $text,
			'status'          => $text,
			'stage'           => $text,
			'story_format'    => $text,
			'main_section_id' => $number,
			'section_name'    => $text,
			'desk_id'         => $number,
			'author_id'       => $number,
			'author_names'    => array(
				'type'  => 'array',
				'items' => $text,
			),
			'image_url'       => $text,
			'url'             => $text,
			'priority'        => $number,
			'word_count'      => $number,
			'is_breaking'     => $flag,
			'needs_review'    => $flag,
			'due_at'          => $moment,
			'published_at'    => $moment,
			'retracted_at'    => $moment,
			'updated_at'      => $text,
		);
	}

	/**
	 * Articles for a list. Everything is read together.
	 *
	 * @param list<array<string, mixed>> $rows Rows of articles.
	 * @return list<array<string, mixed>>
	 */
	public function describe_all( array $rows ): array {
		$ids = array_column( $rows, 'id' );
		_prime_post_caches( $ids, true, true );
		// The address of an article asks for its main section.
		$this->records->prime( $ids );
		$posts = array_filter( array_map( get_post( ... ), $ids ), static fn( mixed $post ): bool => $post instanceof WP_Post );
		_prime_post_caches( array_values( array_filter( array_map( static fn( WP_Post $post ): int => (int) get_post_thumbnail_id( $post ), $posts ) ) ), false, true );
		$bylines = $this->bylines->get_for( $ids );
		$items   = array();
		foreach ( $rows as $row ) {
			$post = get_post( $row['id'] );
			if ( $post instanceof WP_Post ) {
				$items[] = self::describe_for_list( $post, $row, $bylines[ $post->ID ] ?? array() );
			}
		}
		return $items;
	}

	/**
	 * Schema of describe().
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		$text   = array( 'type' => 'string' );
		$number = array( 'type' => 'integer' );
		$flag   = array( 'type' => 'boolean' );
		$ids    = array(
			'type'  => 'array',
			'items' => $number,
		);
		return array(
			'content'         => $text,
			'standfirst'      => $text,
			'slug'            => $text,
			'main_image_id'   => $number,
			'section_ids'     => $ids,
			'topics'          => InputFields::describe_list(
				array(
					'id'   => $number,
					'name' => $text,
				)
			),
			'bylines'         => InputFields::describe_list(
				array(
					'author_profile_id' => $number,
					'display_name'      => $text,
					'credit_role'       => $text,
				)
			),
			'related'         => InputFields::describe_list(
				array(
					'id'       => $number,
					'headline' => $text,
				)
			),
			'has_comments'    => $flag,
			'preview_url'     => $text,
			'created_at'      => $text,
			'autosave_id'     => $number,
			'allowed_actions' => array(
				'type'  => 'array',
				'items' => $text,
			),
		) + self::get_list_fields() + array_intersect_key( ArticleFields::get_input_fields(), array_flip( ArticleFields::DETAILS ) );
	}

	/**
	 * Everything about an article, for the editor.
	 *
	 * @param int   $id    The article.
	 * @param Actor $actor Who is asking.
	 * @return array<string, mixed>
	 */
	public function describe( int $id, Actor $actor ): array {
		list( $post, $row ) = $this->find( $id, $actor );
		$bylines            = $this->bylines->get_for( array( $id ) )[ $id ] ?? array();
		$sections           = wp_get_post_categories( $id );
		$topics             = get_the_terms( $id, Terms::TOPIC );
		$autosave           = wp_get_post_autosave( $id, $actor->user_id );
		$details            = array_intersect_key( $row, array_flip( ArticleFields::DETAILS ) );
		foreach ( array( 'lead_media', 'format_fields', 'search_settings' ) as $name ) {
			$details[ $name ] = (object) $details[ $name ];
		}
		return array(
			'content'         => $post->post_content,
			'standfirst'      => $post->post_excerpt,
			'slug'            => urldecode( $post->post_name ),
			'main_image_id'   => (int) get_post_thumbnail_id( $post ),
			'section_ids'     => is_array( $sections ) ? array_map( intval( ... ), $sections ) : array(),
			'topics'          => array_map(
				static fn( WP_Term $term ): array => array(
					'id'   => $term->term_id,
					'name' => Terms::get_name( $term ),
				),
				is_array( $topics ) ? array_values( $topics ) : array()
			),
			'bylines'         => array_map( static fn( array $byline ): array => array_intersect_key( $byline, array_flip( array( 'author_profile_id', 'display_name', 'credit_role' ) ) ), $bylines ),
			'related'         => array_map(
				fn( int $other ): array => array(
					'id'       => $other,
					'headline' => $this->read_headline( $other, $actor ),
				),
				$details['related_ids']
			),
			'has_comments'    => 'open' === $post->comment_status,
			'preview_url'     => (string) get_preview_post_link( $post ),
			'created_at'      => (string) ( $row['created_at'] ?? $post->post_date_gmt ),
			'autosave_id'     => $autosave && $autosave->post_modified_gmt > $post->post_modified_gmt ? $autosave->ID : 0,
			'allowed_actions' => $this->list_allowed_actions( $actor, $row ),
		) + self::describe_for_list( $post, $row, $bylines ) + $details;
	}

	/**
	 * Whether the person may know that an article exists: readers see it, or it
	 * lies where the person works.
	 *
	 * @param int   $id    The article.
	 * @param Actor $actor Who is asking.
	 */
	public function may_know( int $id, Actor $actor ): bool {
		$scope = $this->access->get_visible_scope( $actor );
		if ( $scope->is_everything ) {
			return true;
		}
		$post = get_post( $id );
		if ( ! $post instanceof WP_Post || 'post' !== $post->post_type ) {
			return false;
		}
		$row = $this->records->get( $post );
		return ArticleVisibility::is_public( $post, $row ) || $scope->contains( ArticleAccess::get_record_scope( $row ) );
	}

	/**
	 * Headline of another article, when the person may know it.
	 *
	 * @param int   $id    The other article.
	 * @param Actor $actor Who is asking.
	 */
	public function read_headline( int $id, Actor $actor ): string {
		$post = get_post( $id );
		return $post instanceof WP_Post && 'post' === $post->post_type && $this->may_know( $id, $actor ) ? $post->post_title : '';
	}

	/**
	 * Buttons that the person may see.
	 *
	 * @param Actor                $actor Who is asking.
	 * @param array<string, mixed> $row   The article.
	 * @return list<string>
	 */
	private function list_allowed_actions( Actor $actor, array $row ): array {
		$can_edit = $this->access->can_edit( $actor, $row );
		$parts    = $can_edit || 'trash' === $row['post_status'] ? array() : $this->access->list_parts( $actor, $row );
		$actions  = array_filter(
			array(
				'edit'         => $can_edit,
				'edit_seo'     => in_array( 'edit_seo', $parts, true ),
				'edit_gallery' => in_array( 'manage_media', $parts, true ),
				'publish'      => $this->access->can( $actor, 'publish_articles', $row ),
				'unpublish'    => $this->access->can( $actor, 'unpublish_articles', $row ),
				'correct'      => 'publish' === $row['post_status'] && $this->access->can( $actor, 'manage_corrections', $row ),
				'suggest'      => 'publish' === $row['post_status'] && ! $can_edit && $this->access->can( $actor, 'create_articles', $row ),
				'share'        => $this->access->can( $actor, 'share_previews', $row ),
				'trash'        => $this->access->can_delete( $actor, $row ),
				'delete'       => $this->access->can( $actor, 'delete_articles', $row ),
			)
		);
		return array_keys( $actions );
	}

	/**
	 * One article of a list.
	 *
	 * @param WP_Post                    $post    The post.
	 * @param array<string, mixed>       $row     Its row.
	 * @param list<array<string, mixed>> $bylines Its authors.
	 * @return array<string, mixed>
	 */
	private static function describe_for_list( WP_Post $post, array $row, array $bylines ): array {
		$section = $row['main_section_id'] ? get_term( $row['main_section_id'], Terms::SECTION ) : null;
		$writer  = $bylines ? false : get_userdata( (int) $post->post_author );
		return array(
			'id'              => $post->ID,
			'version'         => $row['lock_version'],
			'headline'        => $post->post_title,
			'status'          => $post->post_status,
			'stage'           => $row['stage'],
			'story_format'    => $row['story_format'],
			'main_section_id' => $row['main_section_id'],
			'section_name'    => $section instanceof WP_Term ? Terms::get_name( $section ) : '',
			'desk_id'         => $row['desk_id'],
			'author_id'       => (int) $post->post_author,
			'author_names'    => $writer ? array( $writer->display_name ) : array_column( $bylines, 'display_name' ),
			'image_url'       => (string) get_the_post_thumbnail_url( $post, 'thumbnail' ),
			'url'             => ArticleVisibility::is_public( $post, $row ) ? (string) get_permalink( $post ) : '',
			'priority'        => $row['priority'],
			'word_count'      => $row['word_count'],
			'is_breaking'     => $row['is_breaking'],
			'needs_review'    => $row['needs_review'],
			'due_at'          => $row['due_at'],
			'published_at'    => $row['published_at'],
			'retracted_at'    => $row['retracted_at'],
			'updated_at'      => $row['updated_at'],
		);
	}
}
