<?php
/**
 * Credit an invoice.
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

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Part of advertising.
 */
final class CreditInvoice extends Action {

	/**
	 * What is needed.
	 *
	 * @param AdInvoices   $invoices The work.
	 * @param AdOrders     $orders   The work.
	 * @param InvoiceEmail $email    Sends it if wanted.
	 */
	public function __construct(
		private readonly AdInvoices $invoices,
		private readonly AdOrders $orders,
		private readonly InvoiceEmail $email,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'advertising.credit_invoice',
			__( 'Credit an invoice', 'pressylo' ),
			__( 'Issues a credit note for a whole invoice or a part of it.', 'pressylo' ),
			ActionEffect::Write,
			'manage_ad_money',
			InputFields::describe(
				array(
					'invoice_id' => InputFields::id(),
					'version'    => InputFields::id(),
					'amount'     => InputFields::id( 0 ),
					'reason'     => InputFields::text( 190, 1 ),
				),
				array( 'invoice_id', 'version', 'reason' )
			),
			InputFields::describe( AdInvoices::get_all_fields() ),
			AuditGroup::Money,
			is_interactive_only: true
		);
	}

	/**
	 * Two people never credit the same invoice.
	 */
	public function lock(): void {
		$this->invoices->lock();
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When it was cancelled or credited.
	 */
	public function run( array $input, ActionContext $context ): array {
		$row     = $this->invoices->find( $input['invoice_id'], $context->scope );
		$partial = $input['amount'] ?? 0;
		$reason  = sanitize_text_field( $input['reason'] );
		$left    = $row['total_amount'] - $row['credited_amount'];
		if ( InvoiceStatus::Cancelled->value === $row['status'] || $row['credits_invoice_id'] || $left <= 0 || ( ! $partial && $row['credited_amount'] ) ) {
			throw new ActionException( 'wrong_state', esc_html__( 'This invoice cannot be credited. For the rest of it, enter an amount.', 'pressylo' ), 409 );
		}
		if ( $partial && $partial + Money::take_rate( $partial, $row['tax_rate'] ) > $left ) {
			throw ActionException::invalid_input( array( 'amount' => esc_html__( 'This is more than the invoice.', 'pressylo' ) ) );
		}
		$order = array(
			'tax_rate' => $row['tax_rate'],
			'currency' => $row['currency'],
		) + $this->orders->find( $row['order_id'], AccessScope::everything() );
		$lines = $partial ? array(
			array(
				'line_id'     => 0,
				'line_type'   => $row['invoice_lines'][0]['line_type'] ?? OrderLineType::Other->value,
				'campaign_id' => 0,
				'label'       => $reason,
				'price_model' => PriceModel::Fixed->value,
				'quantity'    => 1,
				'unit_amount' => -$partial,
				'amount'      => -$partial,
			),
		) : array_map( static fn( array $line ): array => array( 'amount' => - (int) $line['amount'] ) + $line, array_values( $row['invoice_lines'] ) );
		$id    = $this->invoices->issue( $order, $lines, $partial ? 0 : - (int) $row['discount_amount'], $reason, $context, $row );
		$note  = $this->invoices->find( $id, AccessScope::everything() );
		$total = $note['total_amount'];
		$this->email->send_new( $note, $context );
		return $this->invoices->change( $row, $input['version'], array( 'credited_amount' => $row['credited_amount'] - $total ), $context );
	}
}
