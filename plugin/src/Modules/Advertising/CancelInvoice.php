<?php
/**
 * Cancel an invoice.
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

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Part of advertising.
 */
final class CancelInvoice extends Action {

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
			'advertising.cancel_invoice',
			__( 'Cancel an invoice', 'pressylo' ),
			__( 'Takes an invoice back that nobody paid. Its number stays used.', 'pressylo' ),
			ActionEffect::Write,
			'manage_ad_money',
			InputFields::describe(
				array(
					'invoice_id' => InputFields::id(),
					'version'    => InputFields::id(),
				)
			),
			InputFields::describe( AdInvoices::get_all_fields() ),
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
	 * @throws ActionException When it was paid or credited.
	 */
	public function run( array $input, ActionContext $context ): array {
		$row = $this->invoices->find( $input['invoice_id'], $context->scope );
		if ( InvoiceStatus::Issued->value !== $row['status'] || $row['paid_amount'] || $row['credited_amount'] ) {
			throw new ActionException( 'wrong_state', esc_html__( 'Only an open invoice without payments can be cancelled. Credit it instead.', 'pressylo' ), 409 );
		}
		return $this->invoices->change( $row, $input['version'], array( 'status' => InvoiceStatus::Cancelled->value ), $context );
	}
}
