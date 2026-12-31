<?php
/**
 * Hand in an ad.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Policy;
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
final class SubmitCreative extends Action {

	/**
	 * What is needed.
	 *
	 * @param Creatives          $creatives The work.
	 * @param CreativeRepository $rows      Saves them.
	 * @param Campaigns          $campaigns The work.
	 * @param Policy             $policy    Knows who works here.
	 */
	public function __construct(
		private readonly Creatives $creatives,
		private readonly CreativeRepository $rows,
		private readonly Campaigns $campaigns,
		private readonly Policy $policy,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'advertising.submit_creative',
			__( 'Hand in an ad', 'pressylo' ),
			__( 'Adds an ad to a campaign. Somebody approves it before readers see it.', 'pressylo' ),
			ActionEffect::Write,
			'view_own_campaigns',
			InputFields::describe( array( 'campaign_id' => InputFields::id() ) + Creatives::get_input_fields(), array( 'campaign_id', 'creative_type' ) ),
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
		$campaign = $this->campaigns->find( $input['campaign_id'], $context->scope );
		if ( CampaignStatus::Ended->value === $campaign['status'] ) {
			throw new ActionException( 'wrong_state', esc_html__( 'This campaign has ended already.', 'pressylo' ), 409 );
		}
		if ( ! $this->policy->is_colleague( $context->actor ) ) {
			foreach ( array( 'media_id', 'phone_media_id' ) as $field ) {
				if ( ! empty( $input[ $field ] ) && (int) get_post_field( 'post_author', $input[ $field ] ) !== $context->actor->user_id ) {
					throw ActionException::invalid_input( array( $field => esc_html__( 'Please choose a picture that you have sent in yourself.', 'pressylo' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- A name from the code.
				}
			}
		}
		$values = $this->creatives->read( $input, $campaign );
		$id     = $this->rows->insert(
			$values + array(
				'campaign_id'   => $campaign['id'],
				'advertiser_id' => $campaign['advertiser_id'],
				'sales_user_id' => $campaign['sales_user_id'],
				'review_status' => CreativeStatus::Waiting->value,
				'review_note'   => '',
				'link_problem'  => '',
			),
			$context->actor->user_id
		);
		$context->record_change( RecordChange::create( 'ad_creative', $id, $campaign['name'], array(), $values ) );
		$context->raise_event(
			'creative_submitted',
			array(
				'creative_id' => $id,
				'campaign_id' => $campaign['id'],
			)
		);
		return array_merge( ...$this->creatives->describe_many( array( $this->creatives->find( $id, AccessScope::everything() ) ), array( $campaign['id'] => $campaign['name'] ) ) );
	}
}
