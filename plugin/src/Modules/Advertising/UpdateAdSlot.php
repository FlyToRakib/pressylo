<?php
/**
 * Change a place for ads.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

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
 * Places of the theme keep their name.
 */
final class UpdateAdSlot extends Action {

	/**
	 * What is needed.
	 *
	 * @param AdSlots          $slots All places.
	 * @param AdSlotRepository $rows  What was changed.
	 */
	public function __construct(
		private readonly AdSlots $slots,
		private readonly AdSlotRepository $rows,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'advertising.update_ad_slot',
			__( 'Change a place for ads', 'pressylo' ),
			__( 'Changes sizes, price or use of a place. What is not sent stays as it is.', 'pressylo' ),
			ActionEffect::Write,
			'manage_ad_slots',
			InputFields::describe(
				array(
					'slot_key' => InputFields::text( 60, 1 ),
					'version'  => InputFields::id( 0 ),
				) + InputFields::make_optional(
					array(
						'name'         => InputFields::text( 120, 1 ),
						'sizes'        => AdSlots::describe_sizes(),
						'is_active'    => InputFields::flag(),
						'is_exclusive' => InputFields::flag(),
						'rate_amount'  => InputFields::id( 0 ),
						'rate_model'   => InputFields::choice( array_column( PriceModel::cases(), 'value' ) ),
					)
				),
				array( 'slot_key', 'version' )
			),
			InputFields::describe( AdSlots::get_fields() ),
			AuditGroup::Money,
			is_interactive_only: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When a size is too large.
	 */
	public function run( array $input, ActionContext $context ): array {
		$slot   = $this->slots->find( $input['slot_key'] ) ?? throw ActionException::not_found();
		$values = array_intersect_key( $input, array_flip( array( 'name', 'sizes', 'is_active', 'is_exclusive', 'rate_amount', 'rate_model' ) ) );
		if ( 'own' !== $slot['origin'] ) {
			// The theme names its places.
			unset( $values['name'] );
		} elseif ( isset( $values['name'] ) ) {
			$values['name'] = sanitize_text_field( $values['name'] );
		}
		if ( isset( $values['sizes'] ) ) {
			$values['sizes'] = AdSlots::check_sizes( $values['sizes'], $slot['largest'] );
		}
		$row = $this->rows->find_all()[ $slot['key'] ] ?? null;
		if ( $row ) {
			$this->rows->update( $row['id'], $values, $input['version'] );
			$id = $row['id'];
		} else {
			$id = $this->rows->insert(
				$values + array(
					'slot_key'     => $slot['key'],
					'name'         => $slot['name'],
					'is_own'       => false,
					'sizes'        => $slot['sizes'],
					'is_active'    => $slot['is_active'],
					'is_exclusive' => $slot['is_exclusive'],
					'rate_amount'  => $slot['rate_amount'],
					'rate_model'   => $slot['rate_model'],
				),
				$context->actor->user_id
			);
		}
		$context->record_change( RecordChange::create( 'ad_slot', $id, $slot['name'], array_intersect_key( $slot, $values ), $values ) );
		$context->raise_event( 'ad_slot_updated', array( 'slot_key' => $slot['key'] ) );
		$this->slots->forget();
		return $this->slots->find( $slot['key'] ) ?? throw ActionException::not_found();
	}
}
