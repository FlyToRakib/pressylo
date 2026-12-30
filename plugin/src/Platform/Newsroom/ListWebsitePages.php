<?php
/**
 * Pages of the website for a choice in the settings.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Newsroom;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For example the page with the imprint.
 */
final class ListWebsitePages extends Action {

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'platform.list_website_pages',
			__( 'List the pages of the website', 'pressylo' ),
			__( 'Lists published pages of the website by title, 200 at most.', 'pressylo' ),
			ActionEffect::Read,
			'manage_settings',
			InputFields::describe( array() ),
			self::get_output_schema()
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- It is the same for everybody who may see it.
		$pages = get_posts(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'numberposts' => 200,
				'orderby'     => 'title',
				'order'       => 'ASC',
			)
		);
		$items = array();
		foreach ( $pages as $page ) {
			if ( $page instanceof WP_Post ) {
				$items[] = array(
					'id'    => $page->ID,
					'title' => html_entity_decode( get_the_title( $page ), ENT_QUOTES, 'UTF-8' ),
				);
			}
		}
		return array( 'pages' => $items );
	}
	/**
	 * Schema of the answer.
	 *
	 * @return array<string, mixed>
	 */
	private static function get_output_schema(): array {
		return InputFields::describe(
			array(
				'pages' => InputFields::describe_list(
					array(
						'id'    => array( 'type' => 'integer' ),
						'title' => array( 'type' => 'string' ),
					)
				),
			)
		);
	}
}
