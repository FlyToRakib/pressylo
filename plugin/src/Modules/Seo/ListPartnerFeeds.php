<?php
/**
 * Show feeds of partners.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Part of the search module.
 */
final class ListPartnerFeeds extends Action {

	/**
	 * What is needed.
	 *
	 * @param PartnerFeedRepository $feeds The partners.
	 */
	public function __construct( private readonly PartnerFeedRepository $feeds ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'seo.list_partner_feeds',
			__( 'Show feeds of partners', 'pressylo' ),
			__( 'Lists partners, such as news apps, that read articles with their own address.', 'pressylo' ),
			ActionEffect::Read,
			'manage_search_access',
			InputFields::describe( array() ),
			InputFields::describe(
				array(
					'feeds' => InputFields::describe_list(
						array(
							'id'            => array( 'type' => 'integer' ),
							'name'          => array( 'type' => 'string' ),
							'section_id'    => array( 'type' => 'integer' ),
							'has_full_text' => array( 'type' => 'boolean' ),
							'last_used_on'  => array( 'type' => array( 'string', 'null' ) ),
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
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- It needs no input.
		$names = array_flip( array( 'id', 'name', 'section_id', 'has_full_text', 'last_used_on' ) );
		return array( 'feeds' => array_map( static fn( array $row ): array => array_intersect_key( $row, $names ), $this->feeds->find_all() ) );
	}
}
