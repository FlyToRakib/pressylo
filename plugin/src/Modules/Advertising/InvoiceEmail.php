<?php
/**
 * Sends invoices.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Mail\EmailMessage;
use Pressylo\Platform\Mail\Mailer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * By the hand of a person, or by itself when it is issued.
 */
final class InvoiceEmail {

	/**
	 * What is needed.
	 *
	 * @param AdInvoices $invoices The invoices.
	 * @param Mailer     $mailer   Sends it.
	 * @param AdSettings $settings Whether it goes by itself.
	 */
	public function __construct(
		private readonly AdInvoices $invoices,
		private readonly Mailer $mailer,
		private readonly AdSettings $settings,
	) {
	}

	/**
	 * Sends a new invoice if the newspaper wants that and knows an address.
	 *
	 * @param array<string, mixed> $row     The invoice.
	 * @param ActionContext        $context Who has issued it.
	 * @return array<string, mixed> What AdInvoices::describe() says.
	 */
	public function send_new( array $row, ActionContext $context ): array {
		$is_wanted = $this->settings->read()['sends_invoices'] && is_email( (string) ( $row['parties']['to']['email'] ?? '' ) );
		return $is_wanted ? $this->send( $row, $row['lock_version'], $context ) : $this->invoices->describe( $row );
	}

	/**
	 * Sends it to the advertiser.
	 *
	 * @param array<string, mixed> $row     The invoice.
	 * @param int                  $version What the person has seen.
	 * @param ActionContext        $context Who sends it.
	 * @return array<string, mixed> What AdInvoices::describe() says.
	 * @throws ActionException When it was cancelled or there is no address.
	 */
	public function send( array $row, int $version, ActionContext $context ): array {
		$email   = (string) ( $row['parties']['to']['email'] ?? '' );
		$invoice = $this->invoices->describe( $row );
		if ( InvoiceStatus::Cancelled->value === $row['status'] ) {
			throw new ActionException( 'wrong_state', esc_html__( 'This invoice was cancelled.', 'pressylo' ), 409 );
		}
		if ( ! is_email( $email ) ) {
			throw new ActionException( 'no_email', esc_html__( 'There was no email address when this invoice was issued. Print it, or cancel it and issue it again.', 'pressylo' ), 409 );
		}
		$this->mailer->queue( $this->write( $row, $invoice['open_amount'] ) );

		return $this->invoices->change(
			$row,
			$version,
			array(
				'sent_at' => gmdate( 'Y-m-d H:i:s' ),
				'status'  => $row['status'],
			),
			$context
		);
	}

	/**
	 * The words.
	 *
	 * @param array<string, mixed> $row  The invoice.
	 * @param int                  $open What still has to be paid.
	 */
	public function write( array $row, int $open ): EmailMessage {
		$write = static fn( int $amount ): string => Money::write( $amount, $row['currency'] );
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
		$facts[ __( 'Still to pay', 'pressylo' ) ] = $write( $open );
		$facts[ __( 'Pay until', 'pressylo' ) ]    = wp_date( (string) get_option( 'date_format' ), (int) strtotime( "{$row['due_on']} 12:00:00 UTC" ) ) . '';
		return new EmailMessage(
			(string) ( $row['parties']['to']['email'] ?? '' ),
			'invoice',
			get_locale(),
			/* translators: 1: number of an invoice, 2: name of the newspaper. */
			sprintf( __( 'Invoice %1$s from %2$s', 'pressylo' ), $row['invoice_number'], $row['parties']['from']['name'] ),
			/* translators: %s: name of a person or company. */
			array_values( array_filter( array( sprintf( __( 'Dear %s,', 'pressylo' ), $row['parties']['to']['contact_name'] ? $row['parties']['to']['contact_name'] : $row['parties']['to']['name'] ), __( 'Here is your invoice.', 'pressylo' ), $row['note'] ), static fn( string $line ): bool => '' !== $line ) ),
			facts: $facts,
			record_type: 'ad_invoice',
			record_id: $row['id']
		);
	}

	/**
	 * An invoice that does not exist, for a look at the email.
	 */
	public function get_sample(): EmailMessage {
		$us = array( 'name' => (string) get_option( 'blogname' ) );
		return $this->write(
			array(
				'id'              => 0,
				'invoice_number'  => 'INV-00012',
				'currency'        => $this->settings->read()['currency'],
				'parties'         => array(
					'from' => $us,
					'to'   => array(
						'name'         => __( 'A shop in our town', 'pressylo' ),
						'contact_name' => '',
					),
				),
				'invoice_lines'   => array(
					array(
						'label'  => __( 'Ad at the top of the page', 'pressylo' ),
						'amount' => 25000,
					),
				),
				'discount_amount' => 0,
				'tax_name'        => '',
				'tax_amount'      => 0,
				'total_amount'    => 25000,
				'due_on'          => gmdate( 'Y-m-d', time() + 30 * DAY_IN_SECONDS ),
				'note'            => '',
			),
			25000
		);
	}
}
