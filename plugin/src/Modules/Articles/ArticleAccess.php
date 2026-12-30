<?php
/**
 * Decides who of the Newsroom may do what with an article.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Policy;
use WP_User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Also for wp-admin and the REST API of WordPress, see PublicationGuard.
 */
final class ArticleAccess {

	/**
	 * With each of these somebody works on articles of others and must see them.
	 */
	private const SEEING = array( 'edit_articles', 'publish_articles', 'approve_section_edit', 'approve_copy_edit', 'approve_fact_check', 'approve_legal_review', 'edit_seo', 'publish_social', 'create_photocards' );

	/**
	 * States in which readers see it, or will without anybody doing more.
	 */
	public const PUBLIC_STATES = array( 'publish', 'future', 'private' );

	/**
	 * What is needed.
	 *
	 * @param Policy $policy Rights and limits.
	 */
	public function __construct( private readonly Policy $policy ) {
	}

	/**
	 * Whether our rules count for a user: not for administrators, and not for
	 * roles that only WordPress knows.
	 *
	 * @param WP_User $user A user.
	 */
	public function is_limited( WP_User $user ): bool {
		return ! Policy::is_administrator( $user ) && $this->policy->is_staff( $user );
	}

	/**
	 * Where an article belongs.
	 *
	 * @param array<string, mixed> $row Its row.
	 * @return array<string, int>
	 */
	public static function get_record_scope( array $row ): array {
		return array(
			'own'     => $row['author_id'],
			'section' => $row['main_section_id'],
			'desk'    => $row['desk_id'],
		);
	}

	/**
	 * Articles that the person sees in the Newsroom.
	 *
	 * @param Actor $actor Who is asking.
	 */
	public function get_visible_scope( Actor $actor ): AccessScope {
		$scope = AccessScope::limited_to( array( 'own' => array( $actor->user_id ) ) );
		foreach ( self::SEEING as $permission ) {
			$scope = $scope->merge( $this->policy->get_scope( $actor, $permission ) );
		}
		return $scope;
	}

	/**
	 * Whether the person may change it now.
	 *
	 * @param Actor                $actor Who is asking.
	 * @param array<string, mixed> $row   The article.
	 */
	public function can_edit( Actor $actor, array $row ): bool {
		$scope  = self::get_record_scope( $row );
		$is_own = $actor->user_id > 0 && $row['author_id'] === $actor->user_id && $this->policy->can( $actor, 'edit_own_articles' );
		if ( ! $is_own && ! $this->policy->can( $actor, 'edit_articles', $scope ) ) {
			return false;
		}
		return ! in_array( $row['post_status'], self::PUBLIC_STATES, true ) || $this->policy->can( $actor, 'edit_published_articles', $scope );
	}

	/**
	 * Whether the person may do something that needs one permission.
	 *
	 * @param Actor                $actor      Who is asking.
	 * @param string               $permission E.g. "publish_articles".
	 * @param array<string, mixed> $row        The article.
	 */
	public function can( Actor $actor, string $permission, array $row ): bool {
		return $this->policy->can( $actor, $permission, self::get_record_scope( $row ) );
	}

	/**
	 * Whether the person may move it to the trash.
	 *
	 * @param Actor                $actor Who is asking.
	 * @param array<string, mixed> $row   The article.
	 */
	public function can_delete( Actor $actor, array $row ): bool {
		$is_own_draft = $actor->user_id > 0 && $row['author_id'] === $actor->user_id && ! in_array( $row['post_status'], self::PUBLIC_STATES, true ) && $this->policy->can( $actor, 'edit_own_articles' );
		return $is_own_draft || $this->can( $actor, 'delete_articles', $row );
	}
}
