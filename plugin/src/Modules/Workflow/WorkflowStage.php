<?php
/**
 * One stage of a workflow.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Workflow;

use Pressylo\Extension\Permission;
use Pressylo\Modules\Articles\ArticleStage;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Who approves follows from the stage, so nobody can choose somebody without
 * the right.
 */
final readonly class WorkflowStage {

	/**
	 * What it is.
	 *
	 * @param ArticleStage                                                                             $stage              Which one.
	 * @param list<array{key: string, label: string, is_required: bool, story_formats?: list<string>}> $checklist          What must be done before it goes on.
	 * @param int                                                                                      $time_limit_hours   After how long somebody is told. 0 for never.
	 * @param bool                                                                                     $needs_other_person The writer cannot approve it.
	 */
	public function __construct(
		public ArticleStage $stage,
		public array $checklist = array(),
		public int $time_limit_hours = 0,
		public bool $needs_other_person = false,
	) {
	}

	/**
	 * Permission to send an article on from here.
	 */
	public function get_permission(): string {
		return self::get_permission_for( $this->stage );
	}

	/**
	 * Permission to send an article on from a stage. Empty for the writer.
	 *
	 * @param ArticleStage $stage A stage.
	 */
	public static function get_permission_for( ArticleStage $stage ): string {
		return match ( $stage ) {
			ArticleStage::SectionEdit => 'approve_section_edit',
			ArticleStage::CopyEdit    => 'approve_copy_edit',
			ArticleStage::FactCheck   => 'approve_fact_check',
			ArticleStage::LegalReview => 'approve_legal_review',
			ArticleStage::Ready       => 'publish_articles',
			default                   => '',
		};
	}
}
