<?php
/**
 * Shows earlier versions of a page.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\FrontPage;

use Pressylo\Modules\Articles\Articles;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each can be shown to readers again.
 */
final class ListFrontPageVersions extends Action {

	/**
	 * What is needed.
	 *
	 * @param FrontPageVersionRepository   $versions   Versions of pages.
	 * @param FrontPagePlacementRepository $placements Articles in zones.
	 * @param Articles                     $articles   Headlines.
	 */
	public function __construct(
		private readonly FrontPageVersionRepository $versions,
		private readonly FrontPagePlacementRepository $placements,
		private readonly Articles $articles,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'front_page.list_front_page_versions',
			__( 'Show earlier front pages', 'pressylo' ),
			__( 'Lists the last versions of the front page or of a section page.', 'pressylo' ),
			ActionEffect::Read,
			'manage_front_page',
			InputFields::describe( array( 'page_key' => PagePlanDescription::get_key_field() ), array() ),
			InputFields::describe(
				array(
					'versions' => InputFields::describe_list(
						array(
							'id'            => array( 'type' => 'integer' ),
							'is_live'       => array( 'type' => 'boolean' ),
							'published_at'  => array( 'type' => array( 'string', 'null' ) ),
							'published_by'  => array( 'type' => 'string' ),
							'lead_headline' => array( 'type' => 'string' ),
							'article_count' => array( 'type' => 'integer' ),
						)
					),
				)
			)
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When there is no such page.
	 */
	public function run( array $input, ActionContext $context ): array {
		$page = PlannedPage::from_key( $input['page_key'] );
		$page->check_access( $context->scope );
		$versions = array();
		foreach ( $this->versions->find_published( $page->key ) as $row ) {
			$zones      = $this->placements->find_for_version( $row['id'] );
			$lead       = $zones['lead_story'][0]['article_id'] ?? 0;
			$editor     = get_user_by( 'id', $row['published_by'] );
			$versions[] = array(
				'id'            => $row['id'],
				'is_live'       => FrontPageStatus::Live->value === $row['status'],
				'published_at'  => $row['published_at'],
				'published_by'  => $editor ? $editor->display_name : '',
				'lead_headline' => $this->articles->read_headline( $lead, $context->actor ),
				'article_count' => count( array_merge( array(), ...array_values( $zones ) ) ),
			);
		}
		return array( 'versions' => $versions );
	}
}
