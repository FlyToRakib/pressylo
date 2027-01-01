<?php
/**
 * Action "front_page.list_pages".
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\FrontPage;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use WP_Post;
use WP_Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * By title. Pages stay few, so WordPress counts them itself.
 */
final class ListPages extends Action {

	/**
	 * Pages in one answer.
	 */
	private const PAGE_SIZE = 50;

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'front_page.list_pages',
			__( 'Show pages', 'pressylo' ),
			__( 'Lists pages such as "About us" with their state and address.', 'pressylo' ),
			ActionEffect::Read,
			'manage_pages',
			InputFields::describe(
				array(
					'filter' => array( 'default' => array() ) + InputFields::describe(
						array(
							'search' => InputFields::text( 100 ),
							'status' => InputFields::choice( array( ...SitePages::STATES, 'trash' ) ),
						),
						array()
					),
					'cursor' => InputFields::text( 10 ),
				),
				array()
			),
			InputFields::describe_page( SitePages::get_fields( false ) )
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Everybody with this permission sees all pages.
		$number = max( 1, (int) $input['cursor'] );
		$query  = new WP_Query(
			array(
				'post_type'              => 'page',
				'post_status'            => $input['filter']['status'] ?? SitePages::STATES,
				's'                      => trim( $input['filter']['search'] ?? '' ),
				'search_columns'         => array( 'post_title' ),
				'orderby'                => array(
					'title' => 'ASC',
					'ID'    => 'ASC',
				),
				'posts_per_page'         => self::PAGE_SIZE,
				'paged'                  => $number,
				'update_post_term_cache' => false,
			)
		);
		return array(
			'items'       => array_map( static fn( WP_Post $post ): array => SitePages::describe( $post, false ), array_values( array_filter( (array) $query->posts, static fn( mixed $post ): bool => $post instanceof WP_Post ) ) ),
			'next_cursor' => $query->max_num_pages > $number ? (string) ( $number + 1 ) : null,
		);
	}
}
