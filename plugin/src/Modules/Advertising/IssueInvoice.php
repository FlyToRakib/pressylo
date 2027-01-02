<?php
/**
 * Issue an invoice.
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
final class IssueInvoice extends Action {

	/**
	 * What is needed.
	 *
	 * @param AdOrders     $orders   The work.
	 * @param AdInvoices   $invoices The work.
	 * @param InvoiceEmail $email    Sends it if wanted.
	 */
	public function __construct(
		private readonly AdOrders $orders,
		private readonly AdInvoices $invoices,
		private readonly InvoiceEmail $email,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'advertising.issue_invoice',
			__( 'Issue an invoice', 'pressylo' ),
			__( 'Bills what was sold or delivered and is not billed yet. An invoice cannot be changed later.', 'pressylo' ),
			ActionEffect::Write,
			'manage_ad_money',
			InputFields::describe(
				array(
					'order_id' => InputFields::id(),
					'note'     => InputFields::text( 1000 ),
				),
				array( 'order_id' )
			),
			InputFields::describe( AdInvoices::get_all_fields() ),
			AuditGroup::Money,
			needs_confirmation: true
		);
	}

	/**
	 * Two people never bill the same lines.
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
	 * @throws ActionException When there is nothing to bill.
	 */
	public function run( array $input, ActionContext $context ): array {
		$order = $this->orders->find( $input['order_id'], $context->scope );
		if ( OrderStatus::Draft->value === $order['status'] ) {
			throw new ActionException( 'wrong_state', esc_html__( 'Confirm the order first.', 'pressylo' ), 409 );
		}
		$lines = $this->orders->find_open_lines( $order );
		if ( ! $lines ) {
			throw new ActionException( 'nothing_open', esc_html__( 'Everything is billed already. Views and clicks can be billed after they were delivered.', 'pressylo' ), 409 );
		}
		$net      = array_sum( array_column( $lines, 'amount' ) );
		$discount = $order['net_amount'] > 0 ? (int) round( $order['discount_amount'] * $net / $order['net_amount'] ) : 0;
		$id       = $this->invoices->issue( $order, $lines, $discount, sanitize_textarea_field( $input['note'] ?? '' ), $context );
		return $this->email->send_new( $this->invoices->find( $id, AccessScope::everything() ), $context );
	}
}
