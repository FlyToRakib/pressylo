<?php
/**
 * Refuse an ad.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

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
 * Part of advertising.
 */
final class RejectCreative extends Action {

	/**
	 * What is needed.
	 *
	 * @param Creatives          $creatives The work.
	 * @param CreativeRepository $rows      Saves them.
	 * @param Campaigns          $campaigns The work.
	 */
	public function __construct(
		private readonly Creatives $creatives,
		private readonly CreativeRepository $rows,
		private readonly Campaigns $campaigns,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'advertising.reject_creative',
			__( 'Refuse an ad', 'pressylo' ),
			__( 'Tells why this ad cannot be shown.', 'pressylo' ),
			ActionEffect::Write,
			'approve_creatives',
			InputFields::describe(
				array(
					'creative_id' => InputFields::id(),
					'version'     => InputFields::id(),
					'reason'      => InputFields::text( 500, 1 ),
				)
			),
			InputFields::describe( Creatives::get_fields() ),
			AuditGroup::Money
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When no reason is given.
	 */
	public function run( array $input, ActionContext $context ): array {
		$row      = $this->creatives->find( $input['creative_id'], $context->scope );
		$campaign = $this->campaigns->find( $row['campaign_id'], AccessScope::everything() );
		$reason   = sanitize_textarea_field( $input['reason'] );
		if ( '' === $reason ) {
			throw ActionException::invalid_input( array( 'reason' => esc_html__( 'Please say why.', 'pressylo' ) ) );
		}
		$values = array(
			'review_status' => CreativeStatus::Rejected->value,
			'review_note'   => $reason,
		);
		$this->rows->update( $row['id'], $values, $input['version'] );
		$context->record_change( RecordChange::create( 'ad_creative', $row['id'], $campaign['name'], array_intersect_key( $row, $values ), $values ) );
		$context->raise_event(
			'creative_decided',
			array(
				'creative_id' => $row['id'],
				'campaign_id' => $campaign['id'],
				'is_approved' => false,
			)
		);
		return array_merge( ...$this->creatives->describe_many( array( $this->creatives->find( $row['id'], AccessScope::everything() ) ), array( $campaign['id'] => $campaign['name'] ) ) );
	}
}
