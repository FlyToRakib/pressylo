<?php
/**
 * Lists articles.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Data\ListQuery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Everybody sees the articles that they work on.
 */
final class ListArticles extends Action {

	/**
	 * What is needed.
	 *
	 * @param Articles $articles Finds and describes articles.
	 */
	public function __construct( private readonly Articles $articles ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'articles.list_articles',
			__( 'Show articles', 'pressylo' ),
			__( 'Lists articles of every state and finds them by words, section, topic, desk, author and day.', 'pressylo' ),
			ActionEffect::Read,
			'access_newsroom',
			InputFields::describe(
				array_diff_key(
					ListQuery::get_schema_fields(
						array(
							'search'          => InputFields::text( 100 ),
							'stage'           => InputFields::choice( array_column( ArticleStage::cases(), 'value' ) ),
							'post_status'     => InputFields::choice( array( 'draft', 'pending', 'future', 'publish', 'private' ) ),
							'is_in_trash'     => array( 'type' => 'boolean' ),
							'story_format'    => InputFields::choice( array_column( StoryFormat::cases(), 'value' ) ),
							'section_id'      => InputFields::id(),
							'topic_id'        => InputFields::id(),
							'desk_id'         => InputFields::id(),
							'author_id'       => InputFields::id(),
							'needs_review'    => array( 'type' => 'boolean' ),
							'is_own'          => array( 'type' => 'boolean' ),
							'needs_edit'      => array( 'type' => 'boolean' ),
							'has_deadline'    => array( 'type' => 'boolean' ),
							'is_late'         => array( 'type' => 'boolean' ),
							'published_from'  => InputFields::day(),
							'published_until' => InputFields::day(),
						),
						array( '-updated', 'updated', '-published', 'published', 'due' )
					),
					array( 'fields' => true )
				),
				array()
			),
			InputFields::describe_page( Articles::get_list_fields() )
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array {
		$filter = $input['filter'] ?? array();
		// What was thrown away is only shown when somebody looks for it.
		$filter['is_in_trash'] ??= false;

		$page = $this->articles->list(
			$context->actor,
			ListQuery::from_input(
				array(
					'filter' => self::translate_filters( $filter, $context->actor->user_id ),
					'fields' => array(),
				) + $input
			)
		);
		return array(
			'items'       => $this->articles->describe_all( $page->rows ),
			'next_cursor' => $page->next_cursor,
		);
	}

	/**
	 * Writes the questions of people as columns: "mine", "late" and days in
	 * the time of the publication.
	 *
	 * @param array<string, mixed> $filter  Filters from outside.
	 * @param int                  $user_id Who is asking.
	 * @return array<string, mixed>
	 */
	private static function translate_filters( array $filter, int $user_id ): array {
		$asked  = array_filter( array_intersect_key( $filter, array_flip( array( 'is_own', 'needs_edit', 'has_deadline', 'is_late' ) ) ) );
		$filter = array_diff_key( $filter, array_flip( array( 'is_own', 'needs_edit', 'has_deadline', 'is_late' ) ) );
		foreach ( array(
			'published_from'  => '00:00:00',
			'published_until' => '23:59:59',
		) as $name => $time ) {
			if ( isset( $filter[ $name ] ) ) {
				$filter[ $name ] = get_gmt_from_date( "{$filter[ $name ]} {$time}" );
			}
		}
		if ( isset( $asked['is_own'] ) ) {
			$filter['author_id'] = $user_id;
		}
		if ( isset( $asked['needs_edit'] ) ) {
			$filter['stage'] = array( ArticleStage::SectionEdit->value, ArticleStage::CopyEdit->value, ArticleStage::FactCheck->value, ArticleStage::LegalReview->value );
		}
		if ( isset( $asked['has_deadline'] ) || isset( $asked['is_late'] ) ) {
			$filter['post_status'] = array( 'draft', 'pending' );
			$filter['due_from']    = '1970-01-01 00:00:00';
			$filter['stage']     ??= array_values( array_diff( array_column( ArticleStage::cases(), 'value' ), array( ArticleStage::Spiked->value ) ) );
		}
		if ( isset( $asked['is_late'] ) ) {
			$filter['due_until'] = gmdate( 'Y-m-d H:i:s' );
		}
		return $filter;
	}
}
