<?php
/**
 * Open an invoice.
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

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Part of advertising.
 */
final class GetInvoice extends Action {

	/**
	 * What is needed.
	 *
	 * @param AdInvoices $invoices The work.
	 */
	public function __construct( private readonly AdInvoices $invoices ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'advertising.get_invoice',
			__( 'Open an invoice', 'pressylo' ),
			__( 'Shows an invoice with its lines and payments.', 'pressylo' ),
			ActionEffect::Read,
			'view_own_campaigns',
			InputFields::describe(
				array(
					'invoice_id' => InputFields::id(),
				)
			),
			InputFields::describe( AdInvoices::get_all_fields() )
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
		return $this->invoices->describe( $this->invoices->find( $input['invoice_id'], $context->scope ) );
	}
}
