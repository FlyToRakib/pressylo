<?php
/**
 * Where an article is, and what comes next.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Workflow;

use Pressylo\Modules\Articles\ArticleAccess;
use Pressylo\Modules\Articles\ArticleStage;
use Pressylo\Platform\Access\Actor;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One place for the rules, so the buttons, the actions and wp-admin always
 * agree.
 */
final class ArticleProgress {

	/**
	 * What is needed.
	 *
	 * @param Workflows        $workflows Which stages there are.
	 * @param ArticleChecklist $checklist What must be done.
	 * @param ArticleAccess    $access    Who may do what.
	 */
	public function __construct(
		private readonly Workflows $workflows,
		private readonly ArticleChecklist $checklist,
		private readonly ArticleAccess $access,
	) {
	}

	/**
	 * What stands in the way of a person who wants to send an article on.
	 *
	 * @param array<string, mixed> $row       The article.
	 * @param Actor                $actor     The person.
	 * @param ArticleStage|null    $until     Where it goes. Null for publishing.
	 * @param bool                 $is_strict Count also what breaking news may skip.
	 * @return list<string> Sentences.
	 */
	public function find_problems( array $row, Actor $actor, ?ArticleStage $until = null, bool $is_strict = false ): array {
		$workflow = $this->workflows->find_for_section( $row['main_section_id'] );
		// Breaking news cannot wait. It is marked for editing afterwards.
		$is_fast = ! $is_strict && ! $until && ! empty( $row['is_breaking'] ) && $this->access->can( $actor, 'publish_breaking_news', $row );
		if ( ArticleStage::Writing === $until || $workflow->is_free() || $actor->is_system || $is_fast ) {
			return array();
		}
		$stages = array();
		foreach ( $workflow->get_stages_from( ArticleStage::from( $row['stage'] ) ) as $stage ) {
			if ( $stage->stage === $until ) {
				break;
			}
			$stages[] = $stage;
		}
		$problems = array();
		foreach ( $stages as $stage ) {
			if ( ! $this->access->can( $actor, $stage->get_permission(), $row ) ) {
				/* translators: %s: stage of the workflow, e.g. "Copy edit". */
				$problems[] = sprintf( __( 'Still needed: %s.', 'pressylo' ), $stage->stage->get_label() );
			} elseif ( $stage->needs_other_person && self::is_writer( $row, $actor ) ) {
				/* translators: %s: stage of the workflow, e.g. "Copy edit". */
				$problems[] = sprintf( __( 'Somebody else must do this, not the writer: %s.', 'pressylo' ), $stage->stage->get_label() );
			}
		}
		foreach ( $this->checklist->get( $row['id'] ?? 0, $stages, $row['story_format'] ?? '' ) as $item ) {
			if ( $item['is_required'] && ! $item['is_done'] ) {
				/* translators: %s: something on the checklist, e.g. "Two sources confirm it". */
				$problems[] = sprintf( __( 'Not done yet: %s.', 'pressylo' ), $item['label'] );
			}
		}
		return $problems;
	}

	/**
	 * Whether the person has written it, whatever name stands above it.
	 *
	 * @param array<string, mixed> $row   The article.
	 * @param Actor                $actor The person.
	 */
	private static function is_writer( array $row, Actor $actor ): bool {
		if ( $row['author_id'] === $actor->user_id ) {
			return true;
		}
		// The first saved text belongs to whoever began.
		$versions = wp_get_post_revisions(
			$row['id'] ?? 0,
			array(
				'order'          => 'ASC',
				'orderby'        => 'ID',
				'posts_per_page' => 2,
				'check_enabled'  => false,
			)
		);
		foreach ( $versions as $version ) {
			if ( $version instanceof WP_Post && ! wp_is_post_autosave( $version ) ) {
				return (int) $version->post_author === $actor->user_id;
			}
		}
		return false;
	}

	/**
	 * Where an article stands after a change. Whoever may approve one of the
	 * stages until here is an editor and may improve the text. A writer who
	 * changes it afterwards needs all approvals again. So does an article that
	 * moves to a section with stricter rules.
	 *
	 * @param array<string, mixed> $row             The article before.
	 * @param int                  $main_section_id Its main section afterwards.
	 * @param bool                 $is_text_changed Whether its words or main picture are others.
	 * @param Actor                $actor           Who changes it.
	 */
	public function find_stage_after_change( array $row, int $main_section_id, bool $is_text_changed, Actor $actor ): ArticleStage {
		$stage = ArticleStage::from( $row['stage'] );
		if ( $actor->is_system || 'pending' !== $stage->get_post_status() || in_array( $row['post_status'], ArticleAccess::PUBLIC_STATES, true ) ) {
			return $stage;
		}
		$workflow = $this->workflows->find_for_section( $main_section_id );
		$moved    = array( 'main_section_id' => $main_section_id ) + $row;
		if ( $workflow->key !== $this->workflows->find_for_section( $row['main_section_id'] )->key && $this->find_problems( array( 'stage' => ArticleStage::Writing->value ) + $moved, $actor, $stage ) ) {
			return ArticleStage::Writing;
		}
		$passed = $workflow->get_stages_before( $stage );
		if ( ! $is_text_changed || ! $passed ) {
			return $stage;
		}
		foreach ( array( $stage, ...array_column( $passed, 'stage' ) ) as $one ) {
			$permission = WorkflowStage::get_permission_for( $one );
			if ( '' !== $permission && $this->access->can( $actor, $permission, $moved ) ) {
				return $stage;
			}
		}
		return $passed[0]->stage;
	}

	/**
	 * Stage after the present one. Null when only publishing is left.
	 *
	 * @param array<string, mixed> $row The article.
	 */
	public function find_next( array $row ): ?ArticleStage {
		$stage = ArticleStage::from( $row['stage'] );
		if ( ArticleStage::Spiked === $stage ) {
			return ArticleStage::Writing;
		}
		foreach ( $this->workflows->find_for_section( $row['main_section_id'] )->get_stages_from( $stage ) as $next ) {
			if ( $next->stage !== $stage ) {
				return $next->stage;
			}
		}
		return null;
	}

	/**
	 * Whether the person may send it on from where it is.
	 *
	 * @param array<string, mixed> $row   The article.
	 * @param Actor                $actor The person.
	 */
	public function may_send( array $row, Actor $actor ): bool {
		$stage      = ArticleStage::from( $row['stage'] );
		$permission = WorkflowStage::get_permission_for( $stage );
		return match ( true ) {
			ArticleStage::Spiked === $stage                                        => $this->access->can( $actor, 'spike_articles', $row ),
			in_array( $row['post_status'], ArticleAccess::PUBLIC_STATES, true ) => false,
			'' === $permission                                                     => $this->access->can_edit( $actor, $row ),
			default                                                                => $this->access->can( $actor, $permission, $row ),
		};
	}

	/**
	 * Stages to which the person may send it back.
	 *
	 * @param array<string, mixed> $row   The article.
	 * @param Actor                $actor The person.
	 * @return list<ArticleStage> The first one is the usual one.
	 */
	public function get_ways_back( array $row, Actor $actor ): array {
		$stage      = ArticleStage::from( $row['stage'] );
		$permission = WorkflowStage::get_permission_for( $stage );
		if ( '' === $permission ) {
			return array();
		}
		if ( $this->access->can( $actor, $permission, $row ) ) {
			$before = $this->workflows->find_for_section( $row['main_section_id'] )->get_stages_before( $stage );
			return array( ArticleStage::Returned, ...array_map( static fn( WorkflowStage $one ): ArticleStage => $one->stage, $before ) );
		}
		// The writer has noticed something and takes it back.
		return $row['author_id'] === $actor->user_id && $this->access->can_edit( $actor, $row ) ? array( ArticleStage::Writing ) : array();
	}

	/**
	 * Whether the person may put it aside.
	 *
	 * @param array<string, mixed> $row   The article.
	 * @param Actor                $actor The person.
	 */
	public function may_spike( array $row, Actor $actor ): bool {
		return ArticleStage::Spiked->value !== $row['stage'] && ! in_array( $row['post_status'], array( ...ArticleAccess::PUBLIC_STATES, 'trash' ), true ) && $this->access->can( $actor, 'spike_articles', $row );
	}

	/**
	 * The workflow and the checklist of an article.
	 *
	 * @param array<string, mixed> $row The article.
	 * @return array{Workflow, list<array<string, mixed>>}
	 */
	public function describe( array $row ): array {
		$workflow = $this->workflows->find_for_section( $row['main_section_id'] );
		return array( $workflow, $this->checklist->get( $row['id'], $workflow->is_free() ? array() : $workflow->get_stages_from( ArticleStage::from( $row['stage'] ) ), $row['story_format'] ) );
	}
}
