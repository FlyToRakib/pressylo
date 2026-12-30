<?php
/**
 * Write down a payment.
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
final class RecordAdPayment extends Action {

	/**
	 * What is needed.
	 *
	 * @param AdInvoices          $invoices The work.
	 * @param AdPaymentRepository $payments Saves it.
	 */
	public function __construct(
		private readonly AdInvoices $invoices,
		private readonly AdPaymentRepository $payments,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'advertising.record_ad_payment',
			__( 'Write down a payment', 'pressylo' ),
			__( 'Writes down that an advertiser paid. A negative amount takes a mistake back.', 'pressylo' ),
			ActionEffect::Write,
			'manage_ad_money',
			InputFields::describe(
				array(
					'invoice_id' => InputFields::id(),
					'version'    => InputFields::id(),
					'paid_on'    => InputFields::day(),
					'amount'     => array(
						'type'    => 'integer',
						'minimum' => -100000000000,
						'maximum' => 100000000000,
					),
					'method'     => InputFields::choice( array_column( PaymentMethod::cases(), 'value' ) ),
					'reference'  => InputFields::text( 190 ),
				),
				array( 'invoice_id', 'version', 'paid_on', 'amount', 'method' )
			),
			InputFields::describe( AdInvoices::get_all_fields() ),
			AuditGroup::Money,
			needs_confirmation: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When the amount cannot be right.
	 */
	public function run( array $input, ActionContext $context ): array {
		$row    = $this->invoices->find( $input['invoice_id'], $context->scope );
		$amount = $input['amount'];
		if ( ! in_array( $row['status'], array( InvoiceStatus::Issued->value, InvoiceStatus::Paid->value ), true ) || $row['credits_invoice_id'] ) {
			throw new ActionException( 'wrong_state', esc_html__( 'Nothing has to be paid for this invoice.', 'pressylo' ), 409 );
		}
		if ( 0 === $amount || $amount > AdInvoices::get_open_amount( $row ) || $row['paid_amount'] + $amount < 0 ) {
			throw ActionException::invalid_input( array( 'amount' => esc_html__( 'This is more than what is open.', 'pressylo' ) ) );
		}
		if ( $input['paid_on'] > current_time( 'Y-m-d' ) ) {
			throw ActionException::invalid_input( array( 'paid_on' => esc_html__( 'This day has not come yet.', 'pressylo' ) ) );
		}
		$this->payments->insert(
			array(
				'invoice_id' => $row['id'],
				'paid_on'    => $input['paid_on'],
				'amount'     => $amount,
				'method'     => $input['method'],
				'reference'  => sanitize_text_field( $input['reference'] ?? '' ),
			),
			$context->actor->user_id
		);
		return $this->invoices->change( $row, $input['version'], array( 'paid_amount' => $row['paid_amount'] + $amount ), $context );
	}
}
