<?php
/**
 * Bills for advertisers.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\RecordChange;
use Pressylo\Platform\Brand\Publication;
use Pressylo\Platform\Settings\SettingsRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Numbers have no gaps. What was issued is never changed: a mistake is
 * cancelled or credited.
 */
final class AdInvoices {

	/**
	 * What is needed.
	 *
	 * @param AdInvoiceRepository  $invoices    The invoices.
	 * @param AdPaymentRepository  $payments    What was paid.
	 * @param AdvertiserRepository $advertisers Who pays.
	 * @param AdSettings           $settings    Tax, numbers and days.
	 * @param SettingsRepository   $locks       Only one number at a time.
	 * @param Publication          $publication Who sends the bill.
	 */
	public function __construct(
		private readonly AdInvoiceRepository $invoices,
		private readonly AdPaymentRepository $payments,
		private readonly AdvertiserRepository $advertisers,
		private readonly AdSettings $settings,
		private readonly SettingsRepository $locks,
		private readonly Publication $publication,
	) {
	}

	/**
	 * An invoice.
	 *
	 * @param int         $id    Its id.
	 * @param AccessScope $scope What the person may see.
	 * @return array<string, mixed>
	 * @throws ActionException When it does not exist.
	 */
	public function find( int $id, AccessScope $scope ): array {
		return $this->invoices->find( $id, $scope ) ?? throw ActionException::not_found();
	}

	/**
	 * Only one invoice is made at a time. Comes before anything is read, or two
	 * people bill the same lines.
	 */
	public function lock(): void {
		$this->locks->lock( AdSettings::SECTION );
	}

	/**
	 * Issues an invoice.
	 *
	 * @param array<string, mixed>       $order    The order.
	 * @param list<array<string, mixed>> $lines    Of AdOrders::find_open_lines().
	 * @param int                        $discount In hundredths.
	 * @param string                     $note     For the advertiser.
	 * @param ActionContext              $context  Who wants it.
	 * @param array<string, mixed>|null  $credited The invoice that is credited. Then all amounts are negative.
	 * @return int Id of the invoice.
	 * @throws ActionException When the advertiser does not exist.
	 */
	public function issue( array $order, array $lines, int $discount, string $note, ActionContext $context, ?array $credited = null ): int {
		$this->lock();
		$settings   = $this->settings->read();
		$advertiser = $this->advertisers->find( $order['advertiser_id'], AccessScope::everything() ) ?? throw ActionException::not_found();
		$sequence   = $this->invoices->get_next_sequence();
		$net        = array_sum( array_column( $lines, 'amount' ) );
		$tax        = Money::take_rate( $net - $discount, $order['tax_rate'] );
		$today      = current_time( 'Y-m-d' );
		$values     = array(
			'sequence'           => $sequence,
			'invoice_number'     => $settings['invoice_prefix'] . str_pad( (string) $sequence, 5, '0', STR_PAD_LEFT ),
			'order_id'           => $order['id'],
			'advertiser_id'      => $order['advertiser_id'],
			'sales_user_id'      => $order['sales_user_id'],
			'credits_invoice_id' => $credited['id'] ?? 0,
			'status'             => $credited ? InvoiceStatus::Credited->value : InvoiceStatus::Issued->value,
			'parties'            => $credited['parties'] ?? array(
				'from' => $this->describe_us(),
				'to'   => array_intersect_key( $advertiser, array_flip( array( 'name', 'contact_name', 'email', 'address', 'tax_number' ) ) ),
			),
			'invoice_lines'      => $lines,
			'currency'           => $order['currency'],
			'net_amount'         => $net,
			'discount_amount'    => $discount,
			'tax_name'           => $credited['tax_name'] ?? $settings['tax_name'],
			'tax_rate'           => $order['tax_rate'],
			'tax_amount'         => $tax,
			'total_amount'       => $net - $discount + $tax,
			'paid_amount'        => 0,
			'credited_amount'    => 0,
			'issued_on'          => $today,
			'due_on'             => gmdate( 'Y-m-d', (int) strtotime( "{$today} UTC" ) + ( $credited ? 0 : $settings['days_to_pay'] ) * DAY_IN_SECONDS ),
			'sent_at'            => null,
			'note'               => '' === $note ? $settings['invoice_note'] : $note,
		);
		$id         = $this->invoices->insert( $values, $context->actor->user_id );
		$context->record_change( RecordChange::create( 'ad_invoice', $id, $values['invoice_number'], array(), array_diff_key( $values, array_flip( array( 'parties', 'sequence' ) ) ) ) );
		$context->raise_event( $credited ? 'invoice_credited' : 'invoice_issued', array( 'invoice_id' => $id ) );
		return $id;
	}

	/**
	 * Name and address of the newspaper.
	 *
	 * @return array{name: string, address: string}
	 */
	private function describe_us(): array {
		$facts = $this->publication->get();
		return array(
			'name'    => (string) $facts['name'],
			'address' => trim( (string) ( $facts['address'] ?? '' ) ),
		);
	}

	/**
	 * Writes down a change of paid or credited money.
	 *
	 * @param array<string, mixed> $row     The invoice.
	 * @param int                  $version What the person has seen.
	 * @param array<string, mixed> $changes New values.
	 * @param ActionContext        $context Who wants it.
	 * @return array<string, mixed> What describe() says.
	 */
	public function change( array $row, int $version, array $changes, ActionContext $context ): array {
		$after = $changes + $row;
		if ( ! isset( $changes['status'] ) ) {
			$changes['status'] = self::get_open_amount( array( 'status' => InvoiceStatus::Issued->value ) + $after ) > 0 ? InvoiceStatus::Issued->value : ( $after['paid_amount'] > 0 ? InvoiceStatus::Paid->value : InvoiceStatus::Credited->value );
		}
		$this->invoices->update( $row['id'], $changes, $version );
		$context->record_change( RecordChange::create( 'ad_invoice', $row['id'], $row['invoice_number'], array_intersect_key( $row, $changes ), $changes ) );
		return $this->describe( $this->find( $row['id'], AccessScope::everything() ) );
	}

	/**
	 * What still has to be paid.
	 *
	 * @param array<string, mixed> $row The invoice.
	 */
	public static function get_open_amount( array $row ): int {
		return InvoiceStatus::Issued->value === $row['status'] ? max( 0, $row['total_amount'] - $row['paid_amount'] - $row['credited_amount'] ) : 0;
	}

	/**
	 * Schema of an invoice in a list.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		$text   = array( 'type' => 'string' );
		$number = array( 'type' => 'integer' );
		return array(
			'id'                 => $number,
			'version'            => $number,
			'invoice_number'     => $text,
			'order_id'           => $number,
			'advertiser_id'      => $number,
			'advertiser_name'    => $text,
			'credits_invoice_id' => $number,
			'status'             => InputFields::choice( array_column( InvoiceStatus::cases(), 'value' ) ),
			'is_overdue'         => InputFields::flag(),
			'currency'           => $text,
			'net_amount'         => $number,
			'discount_amount'    => $number,
			'tax_name'           => $text,
			'tax_rate'           => $number,
			'tax_amount'         => $number,
			'total_amount'       => $number,
			'paid_amount'        => $number,
			'credited_amount'    => $number,
			'open_amount'        => $number,
			'issued_on'          => $text,
			'due_on'             => $text,
			'sent_at'            => array( 'type' => array( 'string', 'null' ) ),
			'note'               => $text,
		);
	}

	/**
	 * Schema of an invoice with everything.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_all_fields(): array {
		$text   = array( 'type' => 'string' );
		$number = array( 'type' => 'integer' );
		return self::get_fields() + array(
			'from'          => InputFields::describe(
				array(
					'name'    => $text,
					'address' => $text,
				)
			),
			'to'            => InputFields::describe( array_fill_keys( array( 'name', 'contact_name', 'email', 'address', 'tax_number' ), $text ) ),
			'invoice_lines' => InputFields::describe_list(
				array(
					'label'       => $text,
					'price_model' => InputFields::choice( array_column( PriceModel::cases(), 'value' ) ),
					'quantity'    => $number,
					'unit_amount' => $number,
					'amount'      => $number,
				)
			),
			'payments'      => InputFields::describe_list(
				array(
					'id'        => $number,
					'paid_on'   => $text,
					'amount'    => $number,
					'method'    => InputFields::choice( array_column( PaymentMethod::cases(), 'value' ) ),
					'reference' => $text,
				)
			),
		);
	}

	/**
	 * What a list shows.
	 *
	 * @param array<string, mixed> $row The invoice.
	 * @return array<string, mixed>
	 */
	public static function describe_short( array $row ): array {
		$open = self::get_open_amount( $row );
		return array(
			'version'         => $row['lock_version'],
			'advertiser_name' => $row['parties']['to']['name'] ?? '',
			'open_amount'     => $open,
			'is_overdue'      => $open > 0 && $row['due_on'] < current_time( 'Y-m-d' ),
		) + array_intersect_key( $row, self::get_fields() );
	}

	/**
	 * Everything about an invoice.
	 *
	 * @param array<string, mixed> $row The invoice.
	 * @return array<string, mixed>
	 */
	public function describe( array $row ): array {
		$keep = static fn( array $rows, array $fields ): array => array_map( static fn( array $part ): array => array_intersect_key( $part, $fields ), $rows );
		$all  = self::get_all_fields();
		return self::describe_short( $row ) + array(
			'from'          => $row['parties']['from'],
			'to'            => $row['parties']['to'],
			'invoice_lines' => $keep( $row['invoice_lines'], $all['invoice_lines']['items']['properties'] ),
			'payments'      => $keep( $this->payments->find_for_invoice( $row['id'] ), $all['payments']['items']['properties'] ),
		);
	}
}
