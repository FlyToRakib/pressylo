<?php
/**
 * Change an ad.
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
final class UpdateCreative extends Action {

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
			'advertising.update_creative',
			__( 'Change an ad', 'pressylo' ),
			__( 'Changes an ad. It has to be approved again. What is not sent stays as it is.', 'pressylo' ),
			ActionEffect::Write,
			'manage_own_orders',
			InputFields::describe(
				array(
					'creative_id' => InputFields::id(),
					'version'     => InputFields::id(),
				) + InputFields::make_optional( Creatives::get_input_fields() ),
				array( 'creative_id', 'version' )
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
	 * @throws ActionException When something is wrong.
	 */
	public function run( array $input, ActionContext $context ): array {
		$row      = $this->creatives->find( $input['creative_id'], $context->scope );
		$campaign = $this->campaigns->find( $row['campaign_id'], AccessScope::everything() );
		$values   = $this->creatives->read( $input + $row, $campaign );
		if ( array_intersect_key( $row, $values ) !== array_merge( array_intersect_key( $row, $values ), $values ) ) {
			$values += array(
				'review_status' => CreativeStatus::Waiting->value,
				'review_note'   => '',
				'link_problem'  => '',
			);
		}
		$this->rows->update( $row['id'], $values, $input['version'] );
		$context->record_change( RecordChange::create( 'ad_creative', $row['id'], $campaign['name'], array_intersect_key( $row, $values ), $values ) );
		$context->raise_event( 'campaign_updated', array( 'campaign_id' => $campaign['id'] ) );
		return array_merge( ...$this->creatives->describe_many( array( $this->creatives->find( $row['id'], AccessScope::everything() ) ), array( $campaign['id'] => $campaign['name'] ) ) );
	}
}
