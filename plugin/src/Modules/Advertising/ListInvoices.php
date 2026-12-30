<?php
/**
 * Show invoices.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Data\ListQuery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Part of advertising.
 */
final class ListInvoices extends Action {

	/**
	 * What is needed.
	 *
	 * @param AdInvoiceRepository $rows The invoices.
	 */
	public function __construct( private readonly AdInvoiceRepository $rows ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'advertising.list_invoices',
			__( 'Show invoices', 'pressylo' ),
			__( 'Lists invoices and what is still open.', 'pressylo' ),
			ActionEffect::Read,
			'view_own_campaigns',
			InputFields::describe(
				ListQuery::get_schema_fields(
					array(
						'status'        => InputFields::choice( array_column( InvoiceStatus::cases(), 'value' ) ),
						'advertiser_id' => InputFields::id(),
						'order_id'      => InputFields::id(),
						'search'        => InputFields::text( 100 ),
					)
				),
				array()
			),
			InputFields::describe_page( AdInvoices::get_fields() )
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
		return $this->rows->list( $context->scope, ListQuery::from_input( $input ) )->to_output( AdInvoices::describe_short( ... ) );
	}
}
