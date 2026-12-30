<?php
/**
 * Change an advertiser.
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
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Part of advertising.
 */
final class UpdateAdvertiser extends Action {

	/**
	 * What is needed.
	 *
	 * @param Advertisers          $advertisers The companies.
	 * @param AdvertiserRepository $rows        Saves them.
	 */
	public function __construct(
		private readonly Advertisers $advertisers,
		private readonly AdvertiserRepository $rows,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'advertising.update_advertiser',
			__( 'Change an advertiser', 'pressylo' ),
			__( 'Changes a company that buys ads. What is not sent stays as it is.', 'pressylo' ),
			ActionEffect::Write,
			'manage_own_orders',
			InputFields::describe(
				array(
					'advertiser_id' => InputFields::id(),
					'version'       => InputFields::id(),
				) + InputFields::make_optional( Advertisers::get_input_fields() ),
				array( 'advertiser_id', 'version' )
			),
			InputFields::describe( Advertisers::get_fields() ),
			AuditGroup::Money
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array {
		$row    = $this->advertisers->find( $input['advertiser_id'], $context->scope );
		$values = $this->advertisers->read( $input, $context );
		$this->rows->update( $row['id'], $values, $input['version'] );
		if ( isset( $values['sales_user_id'] ) && $values['sales_user_id'] !== $row['sales_user_id'] ) {
			$this->advertisers->change_sales_person( $row['id'], $values['sales_user_id'] );
		}
		$context->record_change( RecordChange::create( 'advertiser', $row['id'], $row['name'], array_intersect_key( $row, $values ), $values ) );
		return Advertisers::describe( $this->advertisers->find( $row['id'], AccessScope::everything() ) );
	}
}
