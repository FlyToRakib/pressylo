<?php
/**
 * Makes WordPress follow the rules of the newspaper.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

use Pressylo\Core\Container;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Actions\ActionRunner;
use stdClass;
use WP_Error;
use WP_Post;
use WP_Query;
use WP_REST_Request;
use WP_User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The editor of wp-admin, quick and bulk edit, the REST API, XML-RPC and other
 * plugins all pass these hooks. So nobody publishes on a side road what the
 * Newsroom would refuse.
 */
final class PublicationGuard {

	/**
	 * What is needed.
	 *
	 * @param ArticleRecords           $records Rows of articles.
	 * @param ArticleDetailsRepository $details The same for lists.
	 * @param ArticleAccess            $access  Who may do what.
	 * @param ActionRunner             $runner  An action has checked the rights itself.
	 */
	public function __construct(
		private readonly ArticleRecords $records,
		private readonly ArticleDetailsRepository $details,
		private readonly ArticleAccess $access,
		private readonly ActionRunner $runner,
	) {
	}

	/**
	 * Connects it.
	 *
	 * @param Container $container Services.
	 */
	public static function register( Container $container ): void {
		add_filter( 'map_meta_cap', static fn( array $rights, string $right, int $user_id, array $values ): array => in_array( $right, array( 'edit_post', 'delete_post', 'publish_post', 'read_post' ), true ) && isset( $values[0] ) ? $container->get( self::class )->limit_rights( $rights, $right, $user_id, $values[0] ) : $rights, 10, 4 );
		add_filter( 'posts_where', static fn( mixed $where, WP_Query $query ): string => $container->get( self::class )->limit_list( (string) $where, $query ), 10, 2 );
		add_filter( 'wp_insert_post_data', static fn( array $data, array $post ): array => 'post' === $data['post_type'] ? $container->get( self::class )->limit_status( $data, $post ) : $data, 99, 2 );
		add_filter( 'rest_pre_insert_post', static fn( mixed $post, WP_REST_Request $request ): mixed => $post instanceof stdClass ? $container->get( self::class )->answer_rest( $post, $request ) : $post, 10, 2 );
		add_filter( 'pre_trash_post', static fn( mixed $answer, WP_Post $post ): mixed => $container->get( self::class )->keep( $answer, $post ), 10, 2 );
		add_filter( 'pre_delete_post', static fn( mixed $answer, WP_Post $post ): mixed => $container->get( self::class )->keep( $answer, $post ), 10, 2 );
	}

	/**
	 * Lists of wp-admin and of the REST API of WordPress show drafts only to
	 * those who see them in the Newsroom.
	 *
	 * @param string   $where Conditions so far.
	 * @param WP_Query $query The list.
	 */
	public function limit_list( string $where, WP_Query $query ): string {
		$user = wp_get_current_user();
		if ( 0 === $user->ID || ( ! is_admin() && ! wp_is_serving_rest_request() ) || $this->runner->is_running() || array( 'publish' ) === (array) $query->get( 'post_status' ) || ! array_intersect( array( 'post', 'any', '' ), (array) $query->get( 'post_type' ) ) || ! $this->access->is_limited( $user ) ) {
			return $where;
		}
		$scope = $this->access->get_visible_scope( Actor::for_user( $user->ID, Surface::WordPressAdmin ) );
		return $scope->is_everything ? $where : $where . $this->details->write_list_limit( $scope );
	}

	/**
	 * Takes away rights outside of somebody's sections and desks. It never
	 * gives one.
	 *
	 * @param string[] $rights  What WordPress needs.
	 * @param string   $right   What is asked, e.g. "edit_post".
	 * @param int      $user_id Whose right.
	 * @param mixed    $post_id The post.
	 * @return string[]
	 */
	public function limit_rights( array $rights, string $right, int $user_id, mixed $post_id ): array {
		$post = $post_id instanceof WP_Post ? $post_id : get_post( is_numeric( $post_id ) ? (int) $post_id : 0 );
		$user = get_userdata( $user_id );
		if ( ! $post instanceof WP_Post || 'post' !== $post->post_type || 'auto-draft' === $post->post_status || ! $user || ! $this->access->is_limited( $user ) ) {
			return $rights;
		}
		$row   = $this->records->get( $post );
		$actor = Actor::for_user( $user_id, Surface::WordPressAdmin );
		$is_ok = match ( $right ) {
			'read_post'   => ArticleVisibility::is_public( $post, $row ) || $this->access->get_visible_scope( $actor )->contains( ArticleAccess::get_record_scope( $row ) ),
			'delete_post' => $this->access->can_delete( $actor, $row ),
			'edit_post'   => $this->access->can_edit( $actor, $row ),
			default       => $this->access->can( $actor, 'publish_articles', $row ),
		};
		return $is_ok ? $rights : array( 'do_not_allow' );
	}

	/**
	 * An article that somebody may not publish waits for approval instead. One
	 * under embargo stays inside, whoever asks. A public one stays public when
	 * the person may not take it off the website.
	 *
	 * @param array<string, mixed> $data What WordPress will save.
	 * @param array<string, mixed> $post What was sent.
	 * @return array<string, mixed>
	 */
	public function limit_status( array $data, array $post ): array {
		$old = empty( $post['ID'] ) ? null : get_post( (int) $post['ID'] );
		if ( ! in_array( $data['post_status'], ArticleAccess::PUBLIC_STATES, true ) ) {
			if ( $old && ! $this->may_hide( $old, (string) $data['post_status'] ) ) {
				$data['post_status'] = $old->post_status;
			}
			return $data;
		}
		$row = $this->read_row( $old, (int) ( $data['post_author'] ?? 0 ), (array) ( $post['post_category'] ?? array() ) );
		if ( $this->is_too_early( $row, (string) $data['post_status'], (string) $data['post_date_gmt'] ) || ! $this->may_publish( $old, $row ) ) {
			$data['post_status'] = 'pending';
		}
		return $data;
	}

	/**
	 * The same for the REST API of WordPress, but with words.
	 *
	 * @param stdClass        $post    What will be saved.
	 * @param WP_REST_Request $request The request.
	 * @phpstan-param WP_REST_Request<array<string, mixed>> $request
	 */
	public function answer_rest( stdClass $post, WP_REST_Request $request ): stdClass|WP_Error {
		$status = $post->post_status ?? '';
		$old    = empty( $post->ID ) ? null : get_post( (int) $post->ID );
		if ( ! in_array( $status, ArticleAccess::PUBLIC_STATES, true ) ) {
			return ! $old || '' === $status || $this->may_hide( $old, $status ) ? $post : new WP_Error( 'pressylo_permission_denied', __( 'You do not have permission to take this article off the website.', 'pressylo' ), array( 'status' => 403 ) );
		}
		$row = $this->read_row( $old, (int) ( $post->post_author ?? get_current_user_id() ), (array) ( $request['categories'] ?? array() ) );
		if ( $this->is_too_early( $row, $status, (string) ( $post->post_date_gmt ?? $old->post_date_gmt ?? '' ) ) ) {
			return new WP_Error( 'pressylo_embargo', __( 'This article is under embargo and cannot be published yet.', 'pressylo' ), array( 'status' => 409 ) );
		}
		if ( ! $this->may_publish( $old, $row ) ) {
			return new WP_Error( 'pressylo_permission_denied', __( 'You do not have permission to publish this article.', 'pressylo' ), array( 'status' => 403 ) );
		}
		return $post;
	}

	/**
	 * Keeps an article that the person may not delete.
	 *
	 * @param mixed   $answer Null when WordPress may go on.
	 * @param WP_Post $post   The post.
	 */
	public function keep( mixed $answer, WP_Post $post ): mixed {
		$user = wp_get_current_user();
		if ( null !== $answer || 'post' !== $post->post_type || 'auto-draft' === $post->post_status || $this->runner->is_running() || 0 === $user->ID || ! $this->access->is_limited( $user ) ) {
			return $answer;
		}
		return $this->access->can_delete( Actor::for_user( $user->ID, Surface::WordPressAdmin ), $this->records->get( $post ) ) ? $answer : false;
	}

	/**
	 * Whether whoever is signed in may take it off the website. For the trash
	 * keep() decides.
	 *
	 * @param WP_Post $old    The post.
	 * @param string  $status New state, not a public one.
	 */
	private function may_hide( WP_Post $old, string $status ): bool {
		$user = wp_get_current_user();
		if ( 'post' !== $old->post_type || 'trash' === $status || ! in_array( $old->post_status, ArticleAccess::PUBLIC_STATES, true ) || $this->runner->is_running() || 0 === $user->ID || ! $this->access->is_limited( $user ) ) {
			return true;
		}
		return $this->access->can( Actor::for_user( $user->ID, Surface::WordPressAdmin ), 'unpublish_articles', $this->records->get( $old ) );
	}

	/**
	 * Row of an old article, or what a new one will be.
	 *
	 * @param WP_Post|null $old         The post, when it exists.
	 * @param int          $author_id   Who writes it.
	 * @param array<mixed> $section_ids Sections that were sent.
	 * @return array<string, mixed>
	 */
	private function read_row( ?WP_Post $old, int $author_id, array $section_ids ): array {
		$sections = array_values( array_filter( array_map( absint( ... ), array_filter( $section_ids, is_scalar( ... ) ) ) ) );
		$row      = $old && 'auto-draft' !== $old->post_status ? $this->records->get( $old ) : array(
			'author_id'       => $author_id,
			'main_section_id' => 0,
			'post_status'     => 'auto-draft',
		) + ArticleRecords::get_start_values();
		if ( $sections && ! in_array( $row['main_section_id'], $sections, true ) ) {
			$row['main_section_id'] = $sections[0];
		}
		return $row;
	}

	/**
	 * Whether an embargo forbids this state.
	 *
	 * @param array<string, mixed> $row    The article.
	 * @param string               $status New state.
	 * @param string               $date   When it would be published.
	 */
	private function is_too_early( array $row, string $status, string $date ): bool {
		return 'private' !== $status && ArticleVisibility::is_under_embargo( $row, 'future' === $status ? $date : '' );
	}

	/**
	 * Whether whoever is signed in may make it public. An article that already
	 * is stays so. Work without a person, such as the clock of WordPress, is
	 * allowed.
	 *
	 * @param WP_Post|null         $old The post, when it exists.
	 * @param array<string, mixed> $row Its row.
	 */
	private function may_publish( ?WP_Post $old, array $row ): bool {
		$user = wp_get_current_user();
		if ( $this->runner->is_running() || ( $old && in_array( $old->post_status, ArticleAccess::PUBLIC_STATES, true ) ) || ! $user instanceof WP_User || 0 === $user->ID || ! $this->access->is_limited( $user ) ) {
			return true;
		}
		$actor = Actor::for_user( $user->ID, Surface::WordPressAdmin );
		return $this->access->can( $actor, 'publish_articles', $row ) && ! PublishingRules::find_problems( $row, $actor );
	}
}
