<?php
/**
 * Add a place for ads.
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
 * Its name in code never changes, because pages use it.
 */
final class CreateAdSlot extends Action {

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
			'advertising.create_ad_slot',
			__( 'Add a place for ads', 'pressylo' ),
			__( 'Adds a place that can stand in a text or in a widget area.', 'pressylo' ),
			ActionEffect::Write,
			'manage_ad_slots',
			InputFields::describe(
				array(
					'name'         => InputFields::text( 120, 1 ),
					'sizes'        => AdSlots::describe_sizes(),
					'is_active'    => InputFields::flag(),
					'is_exclusive' => InputFields::flag(),
					'rate_amount'  => InputFields::id( 0 ),
					'rate_model'   => InputFields::choice( array_column( PriceModel::cases(), 'value' ) ),
				),
				array( 'name', 'sizes' )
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
		$name = sanitize_text_field( $input['name'] );
		$key  = 'own_' . substr( trim( (string) preg_replace( '/[^a-z0-9]+/', '_', strtolower( remove_accents( $name ) ) ), '_' ), 0, 40 );
		while ( 'own_' === $key || $this->slots->find( $key ) ) {
			$key = 'own_' . strtolower( wp_generate_password( 8, false ) );
		}
		$values = array(
			'slot_key'     => $key,
			'name'         => $name,
			'is_own'       => true,
			'sizes'        => AdSlots::check_sizes( $input['sizes'], array_fill_keys( AdSlots::DEVICES, '1280x600' ) ),
			'is_active'    => $input['is_active'] ?? true,
			'is_exclusive' => $input['is_exclusive'] ?? false,
			'rate_amount'  => $input['rate_amount'] ?? 0,
			'rate_model'   => $input['rate_model'] ?? PriceModel::Fixed->value,
		);
		$id     = $this->rows->insert( $values, $context->actor->user_id );
		$context->record_change( RecordChange::create( 'ad_slot', $id, $name, array(), $values ) );
		$this->slots->forget();
		return $this->slots->find( $key ) ?? throw ActionException::not_found();
	}
}
