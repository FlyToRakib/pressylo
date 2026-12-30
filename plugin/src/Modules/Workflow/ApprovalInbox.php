<?php
/**
 * Articles that the person can approve.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Workflow;

use Pressylo\Modules\Articles\ArticleStage;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Actor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * In every stage for which the person has the right. Own ones only when they are ready, because then nobody else has to look.
 */
final class ApprovalInbox extends ArticleInboxSource {

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'workflow.approvals';
	}

	/**
	 * Heading of the group.
	 */
	public function get_label(): string {
		return __( 'Waiting for approval', 'pressylo' );
	}

	/**
	 * Which articles wait.
	 *
	 * @param Actor $actor Who is asking.
	 * @return list<array{AccessScope, array<string, mixed>}>
	 */
	protected function get_searches( Actor $actor ): array {
		$groups = array();
		foreach ( array( ArticleStage::SectionEdit, ArticleStage::CopyEdit, ArticleStage::FactCheck, ArticleStage::LegalReview ) as $stage ) {
			$scope = $this->policy->get_scope( $actor, WorkflowStage::get_permission_for( $stage ) );
			$key   = (string) wp_json_encode( array( $scope->is_everything, $scope->get_ids( 'own' ), $scope->get_ids( 'section' ), $scope->get_ids( 'desk' ) ) );

			$groups[ $key ]              ??= array( $scope, array( 'not_author_id' => $actor->user_id ) );
			$groups[ $key ][1]['stage'][]  = $stage->value;
		}
		$ready = array( $this->policy->get_scope( $actor, 'publish_articles' ), array( 'stage' => ArticleStage::Ready->value ) );
		return array( ...array_values( $groups ), $ready );
	}
}
