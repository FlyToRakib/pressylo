<?php
/**
 * Send an invoice.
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
use Pressylo\Platform\Mail\EmailMessage;
use Pressylo\Platform\Mail\Mailer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Part of advertising.
 */
final class SendInvoice extends Action {

	/**
	 * What is needed.
	 *
	 * @param AdInvoices $invoices The work.
	 * @param Mailer     $mailer   Sends it.
	 */
	public function __construct(
		private readonly AdInvoices $invoices,
		private readonly Mailer $mailer,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'advertising.send_invoice',
			__( 'Send an invoice', 'pressylo' ),
			__( 'Sends an invoice to the advertiser by email.', 'pressylo' ),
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
			needs_confirmation: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When it was cancelled or there is no address.
	 */
	public function run( array $input, ActionContext $context ): array {
		$row     = $this->invoices->find( $input['invoice_id'], $context->scope );
		$email   = (string) ( $row['parties']['to']['email'] ?? '' );
		$write   = static fn( int $amount ): string => Money::write( $amount, $row['currency'] );
		$invoice = $this->invoices->describe( $row );
		if ( InvoiceStatus::Cancelled->value === $row['status'] ) {
			throw new ActionException( 'wrong_state', esc_html__( 'This invoice was cancelled.', 'pressylo' ), 409 );
		}
		if ( ! is_email( $email ) ) {
			throw new ActionException( 'no_email', esc_html__( 'There was no email address when this invoice was issued. Print it, or cancel it and issue it again.', 'pressylo' ), 409 );
		}
		$facts = array();
		foreach ( $row['invoice_lines'] as $number => $line ) {
			$facts[ ( $number + 1 ) . '. ' . $line['label'] ] = $write( $line['amount'] );
		}
		if ( $row['discount_amount'] ) {
			$facts[ __( 'Discount', 'pressylo' ) ] = $write( - (int) $row['discount_amount'] );
		}
		if ( $row['tax_amount'] ) {
			$facts[ '' === $row['tax_name'] ? __( 'Tax', 'pressylo' ) : $row['tax_name'] ] = $write( $row['tax_amount'] );
		}
		$facts[ __( 'Total', 'pressylo' ) ]        = $write( $row['total_amount'] );
		$facts[ __( 'Still to pay', 'pressylo' ) ] = $write( $invoice['open_amount'] );
		$facts[ __( 'Pay until', 'pressylo' ) ]    = wp_date( (string) get_option( 'date_format' ), (int) strtotime( "{$row['due_on']} 12:00:00 UTC" ) ) . '';
		$this->mailer->queue(
			new EmailMessage(
				$email,
				'invoice',
				get_locale(),
				/* translators: 1: number of an invoice, 2: name of the newspaper. */
				sprintf( __( 'Invoice %1$s from %2$s', 'pressylo' ), $row['invoice_number'], $row['parties']['from']['name'] ),
				/* translators: %s: name of a person or company. */
				array_values( array_filter( array( sprintf( __( 'Dear %s,', 'pressylo' ), $row['parties']['to']['contact_name'] ? $row['parties']['to']['contact_name'] : $row['parties']['to']['name'] ), __( 'Here is your invoice.', 'pressylo' ), $row['note'] ), static fn( string $line ): bool => '' !== $line ) ),
				facts: $facts,
				record_type: 'ad_invoice',
				record_id: $row['id']
			)
		);
		return $this->invoices->change(
			$row,
			$input['version'],
			array(
				'sent_at' => gmdate( 'Y-m-d H:i:s' ),
				'status'  => $row['status'],
			),
			$context
		);
	}
}
