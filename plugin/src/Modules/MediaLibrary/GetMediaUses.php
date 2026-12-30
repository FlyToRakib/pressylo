<?php
/**
 * Shows where a file is used.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\MediaLibrary;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Before somebody changes or deletes it.
 */
final class GetMediaUses extends Action {

	private const PAGE_SIZE = 50;

	/**
	 * What is needed.
	 *
	 * @param MediaUseRepository $uses Which article shows which file.
	 */
	public function __construct( private readonly MediaUseRepository $uses ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'media_library.get_media_uses',
			__( 'Show where a file is used', 'pressylo' ),
			__( 'Lists the articles that show a file. Drafts that you may not see are left out.', 'pressylo' ),
			ActionEffect::Read,
			'access_newsroom',
			InputFields::describe(
				array(
					'attachment_id' => InputFields::id(),
					'cursor'        => InputFields::text( 20 ),
				),
				array( 'attachment_id' )
			),
			InputFields::describe_page(
				array(
					'id'     => array( 'type' => 'integer' ),
					'title'  => array( 'type' => 'string' ),
					'status' => array( 'type' => 'string' ),
				)
			),
			is_for_colleagues: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When there is no such file.
	 */
	public function run( array $input, ActionContext $context ): array {
		if ( 'attachment' !== get_post_type( $input['attachment_id'] ) ) {
			throw ActionException::not_found();
		}
		$ids  = $this->uses->get_articles( $input['attachment_id'], self::PAGE_SIZE + 1, (int) $input['cursor'] );
		$more = count( $ids ) > self::PAGE_SIZE;
		$ids  = array_slice( $ids, 0, self::PAGE_SIZE );
		_prime_post_caches( $ids, false, false );
		return array(
			'items'       => array_map(
				static fn( WP_Post $post ): array => array(
					'id'     => $post->ID,
					'title'  => $post->post_title,
					'status' => $post->post_status,
				),
				array_values( array_filter( array_map( get_post( ... ), $ids ), static fn( mixed $post ): bool => $post instanceof WP_Post && ( 'publish' === $post->post_status || $context->actor->is_system || user_can( $context->actor->user_id, 'read_post', $post->ID ) ) ) )
			),
			'next_cursor' => $more ? (string) end( $ids ) : null,
		);
	}
}
