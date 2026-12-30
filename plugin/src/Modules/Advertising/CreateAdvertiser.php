<?php
/**
 * Add an advertiser.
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
final class CreateAdvertiser extends Action {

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
			'advertising.create_advertiser',
			__( 'Add an advertiser', 'pressylo' ),
			__( 'Adds a company that buys ads.', 'pressylo' ),
			ActionEffect::Write,
			'manage_own_orders',
			InputFields::describe( Advertisers::get_input_fields(), array( 'name' ) ),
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
		$values = $this->advertisers->read( $input, $context );
		$id     = $this->rows->insert( $values, $context->actor->user_id );
		$context->record_change( RecordChange::create( 'advertiser', $id, $values['name'], array(), $values ) );
		return Advertisers::describe( $this->advertisers->find( $id, AccessScope::everything() ) );
	}
}
