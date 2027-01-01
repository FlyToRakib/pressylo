<?php
/**
 * What must be done before an article goes on.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Workflow;

use Pressylo\Modules\MediaLibrary\MediaDetailsRepository;
use Pressylo\Modules\Taxonomy\Terms;
use Pressylo\Platform\Access\AccessScope;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Joins the wishes of the workflow, what was ticked and what is seen in the
 * article itself.
 */
final class ArticleChecklist {

	/**
	 * What is needed.
	 *
	 * @param ChecklistRepository    $ticks Ticks of people.
	 * @param MediaDetailsRepository $media Credits.
	 */
	public function __construct(
		private readonly ChecklistRepository $ticks,
		private readonly MediaDetailsRepository $media,
	) {
	}

	/**
	 * Items of some stages, each one once.
	 *
	 * @param int                 $article_id The article. 0 for one that is not saved yet.
	 * @param list<WorkflowStage> $stages     Stages.
	 * @param string              $format     Kind of the story.
	 * @return list<array{key: string, label: string, stage: string, is_required: bool, is_automatic: bool, is_done: bool, checked_by: int}>
	 */
	public function get( int $article_id, array $stages, string $format ): array {
		$ticks = null;
		$items = array();
		foreach ( $stages as $stage ) {
			foreach ( $stage->checklist as $item ) {
				if ( ! empty( $item['story_formats'] ) && ! in_array( $format, $item['story_formats'], true ) ) {
					continue;
				}
				$key = $item['key'];
				if ( isset( $items[ $key ] ) ) {
					$items[ $key ]['is_required'] = $items[ $key ]['is_required'] || $item['is_required'];
					continue;
				}
				$rule = ChecklistRule::tryFrom( $key );
				if ( $rule && $rule->is_about_picture() && ! has_post_thumbnail( $article_id ) ) {
					// Without a picture there is nothing to check. "Done" would be wrong.
					continue;
				}
				$ticks       ??= $this->ticks->get_for( $article_id );
				$items[ $key ] = array(
					'key'          => $key,
					'label'        => '' === $item['label'] && $rule ? $rule->get_label() : $item['label'],
					'stage'        => $stage->stage->value,
					'is_required'  => $item['is_required'],
					'is_automatic' => $rule && $rule->is_automatic(),
					'is_done'      => $rule && $rule->is_automatic() ? $this->is_met( $rule, $article_id ) : isset( $ticks[ $key ] ),
					'checked_by'   => $ticks[ $key ] ?? 0,
				);
			}
		}
		return array_values( $items );
	}

	/**
	 * Looks at the article itself.
	 *
	 * @param ChecklistRule $rule       What is asked.
	 * @param int           $article_id The article.
	 */
	private function is_met( ChecklistRule $rule, int $article_id ): bool {
		$image_id = (int) get_post_thumbnail_id( $article_id );
		return match ( $rule ) {
			ChecklistRule::MainImage   => $image_id > 0,
			ChecklistRule::ImageCredit => $this->has_credit( $image_id ),
			ChecklistRule::AltText     => '' !== trim( (string) get_post_meta( $image_id, '_wp_attachment_image_alt', true ) ),
			ChecklistRule::Standfirst  => '' !== trim( get_post( $article_id )->post_excerpt ?? '' ),
			ChecklistRule::Topic       => has_term( '', Terms::TOPIC, $article_id ),
			default                    => false,
		};
	}

	/**
	 * Whether somebody is named for a picture.
	 *
	 * @param int $image_id The picture.
	 */
	private function has_credit( int $image_id ): bool {
		$details = $this->media->find_by_attachments( array( $image_id ), AccessScope::everything() )[ $image_id ] ?? array();
		return '' !== ( $details['credit'] ?? '' );
	}
}
