<?php
/**
 * The way of an article to its publication.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Workflow;

use Pressylo\Modules\Articles\ArticleStage;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The last stage is always "ready". From there it is published.
 */
final readonly class Workflow {

	/**
	 * Its stages.
	 *
	 * @param string              $key    One of Workflows::KEYS.
	 * @param list<WorkflowStage> $stages In their order.
	 */
	public function __construct( public string $key, public array $stages ) {
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return match ( $this->key ) {
			'simple'   => __( 'Simple: write, approve, publish', 'pressylo' ),
			'standard' => __( 'Standard: with copy edit', 'pressylo' ),
			'strict'   => __( 'Strict: with fact-check and legal review', 'pressylo' ),
			default    => __( 'No approval', 'pressylo' ),
		};
	}

	/**
	 * Whether everybody who may publish can do so at once.
	 */
	public function is_free(): bool {
		return Workflows::FREE === $this->key;
	}

	/**
	 * Stages that an article still has before it, the present one first. When
	 * its stage was taken out of the workflow, it goes on with the next one.
	 *
	 * @param ArticleStage $stage Where it is.
	 * @return list<WorkflowStage>
	 */
	public function get_stages_from( ArticleStage $stage ): array {
		$place = self::get_place( $stage );
		return array_values( array_filter( $this->stages, static fn( WorkflowStage $one ): bool => self::get_place( $one->stage ) >= $place ) );
	}

	/**
	 * Stages before another one, to which an article can go back.
	 *
	 * @param ArticleStage $stage Where it is.
	 * @return list<WorkflowStage>
	 */
	public function get_stages_before( ArticleStage $stage ): array {
		$place = self::get_place( $stage );
		return array_values( array_filter( $this->stages, static fn( WorkflowStage $one ): bool => self::get_place( $one->stage ) < $place ) );
	}

	/**
	 * Order of the stages.
	 *
	 * @param ArticleStage $stage A stage.
	 */
	private static function get_place( ArticleStage $stage ): int {
		return match ( $stage ) {
			ArticleStage::SectionEdit                          => 1,
			ArticleStage::CopyEdit                             => 2,
			ArticleStage::FactCheck                            => 3,
			ArticleStage::LegalReview                          => 4,
			ArticleStage::Ready                                => 5,
			ArticleStage::Scheduled, ArticleStage::Published   => 6,
			default                                            => 0,
		};
	}
}
