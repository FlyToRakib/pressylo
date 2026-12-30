<?php
/**
 * End the feed of a partner.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Part of the search module.
 */
final class DeletePartnerFeed extends Action {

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
			'seo.delete_partner_feed',
			__( 'End the feed of a partner', 'pressylo' ),
			__( 'The address of this partner stops working.', 'pressylo' ),
			ActionEffect::Destructive,
			'manage_search_access',
			InputFields::describe( array( 'feed_id' => InputFields::id() ) ),
			InputFields::describe( array( 'id' => array( 'type' => 'integer' ) ) ),
			AuditGroup::Administration,
			needs_confirmation: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When there is none.
	 */
	public function run( array $input, ActionContext $context ): array {
		$row = $this->feeds->find( $input['feed_id'], AccessScope::everything() ) ?? throw ActionException::not_found();
		$this->feeds->delete_forever( $row['id'] );
		$context->record_change( RecordChange::create( 'partner_feed', $row['id'], $row['name'], array( 'has_full_text' => $row['has_full_text'] ), array() ) );
		return array( 'id' => $row['id'] );
	}
}
