<?php
/**
 * An invoice was not paid.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

use Pressylo\Extension\NotificationType;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Notifications\NewNotification;
use Pressylo\Platform\Notifications\Recipients;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For the seller and the managers of advertising.
 */
final class InvoiceOverdue extends NotificationType {

	/**
	 * What is needed.
	 *
	 * @param AdInvoiceRepository $invoices   The invoices.
	 * @param Recipients          $recipients Finds people by their rights.
	 */
	public function __construct(
		private readonly AdInvoiceRepository $invoices,
		private readonly Recipients $recipients,
	) {
	}

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'invoice_overdue';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'An invoice was not paid in time', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'invoice_overdue';
	}

	/**
	 * What is remembered.
	 *
	 * @param array<string, mixed> $payload "invoice_id".
	 */
	public function describe( array $payload ): ?NewNotification {
		$row = $this->invoices->find( $payload['invoice_id'], AccessScope::everything() );
		return $row ? new NewNotification(
			"invoice_overdue:{$row['id']}",
			"ads/invoices/{$row['id']}",
			array(
				'number'     => $row['invoice_number'],
				'advertiser' => $row['parties']['to']['name'] ?? '',
			),
			'ad_invoice',
			$row['id']
		) : null;
	}

	/**
	 * Who sold it.
	 *
	 * @param array<string, mixed> $payload As above.
	 * @return list<int>
	 */
	public function get_recipients( array $payload ): array {
		$row = $this->invoices->find( $payload['invoice_id'], AccessScope::everything() );
		return $row ? $this->recipients->find_with_permission( 'view_ad_reports', array( 'own' => $row['sales_user_id'] ) ) : array();
	}

	/**
	 * Others may have done it.
	 */
	public function get_watched_record(): string {
		return 'ad_invoice';
	}

	/**
	 * Whether nothing waits any more.
	 *
	 * @param int $record_id The record.
	 */
	public function is_done( int $record_id ): bool {
		return InvoiceStatus::Issued->value !== ( $this->invoices->find( $record_id, AccessScope::everything() )['status'] ?? '' );
	}

	/**
	 * The words.
	 *
	 * @param array<string, mixed> $content What was remembered.
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- The placeholders are filled in later.
		return array(
			'title' => __( 'An invoice was not paid', 'pressylo' ),
			'text'  => __( '{advertiser} has not paid invoice {number} in time.', 'pressylo' ),
		);
	}

	/**
	 * What the words may use.
	 *
	 * @return array<string, string>
	 */
	public function get_placeholders(): array {
		return array(
			'advertiser' => __( 'Name of the advertiser', 'pressylo' ),
			'number'     => __( 'Number of the invoice', 'pressylo' ),
		);
	}

	/**
	 * Channels that are on at first.
	 *
	 * @return list<string>
	 */
	public function get_start_channels(): array {
		return array( 'email' );
	}

	/**
	 * Others never get it.
	 */
	public function get_permission(): string {
		return 'view_ad_reports';
	}
}
