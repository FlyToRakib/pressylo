<?php
/**
 * What was sold.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Accounts\StaffAccounts;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An order can hold ads, articles, notices and everything else on one bill.
 */
final class AdOrders {

	/**
	 * What is needed.
	 *
	 * @param AdOrderRepository     $orders      The orders.
	 * @param AdOrderLineRepository $lines       What they contain.
	 * @param AdInvoiceRepository   $invoices    What was billed already.
	 * @param Advertisers           $advertisers Who pays.
	 * @param CampaignRepository    $campaigns   What is delivered.
	 * @param AdSettings            $settings    Currency and tax.
	 */
	public function __construct(
		private readonly AdOrderRepository $orders,
		private readonly AdOrderLineRepository $lines,
		private readonly AdInvoiceRepository $invoices,
		private readonly Advertisers $advertisers,
		private readonly CampaignRepository $campaigns,
		private readonly AdSettings $settings,
	) {
	}

	/**
	 * An order.
	 *
	 * @param int         $id    Its id.
	 * @param AccessScope $scope What the person may see.
	 * @return array<string, mixed>
	 * @throws ActionException When it does not exist.
	 */
	public function find( int $id, AccessScope $scope ): array {
		return $this->orders->find( $id, $scope ) ?? throw ActionException::not_found();
	}

	/**
	 * Fields that a person fills in.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_input_fields(): array {
		return array(
			'advertiser_id'   => InputFields::id(),
			'starts_on'       => array( 'default' => '' ) + self::describe_day(),
			'ends_on'         => array( 'default' => '' ) + self::describe_day(),
			'discount_amount' => InputFields::id( 0 ),
			'is_confirmed'    => InputFields::flag(),
			'note'            => InputFields::text( 1000 ),
			'lines'           => array(
				'type'     => 'array',
				'maxItems' => 100,
				'default'  => array(),
				'items'    => InputFields::describe(
					array(
						'id'          => InputFields::id( 0 ),
						'line_type'   => InputFields::choice( array_column( OrderLineType::cases(), 'value' ) ),
						'label'       => InputFields::text( 190, 1 ),
						'campaign_id' => InputFields::id( 0 ),
						'price_model' => array( 'default' => PriceModel::Fixed->value ) + InputFields::choice( array_column( PriceModel::cases(), 'value' ) ),
						'quantity'    => array(
							'type'    => 'integer',
							'minimum' => 1,
							'maximum' => 10000000,
							'default' => 1,
						),
						'unit_amount' => array(
							'type'    => 'integer',
							'minimum' => 0,
							'maximum' => 100000000000,
						),
					),
					array( 'line_type', 'label', 'unit_amount' )
				),
			),
		);
	}

	/**
	 * A day, or nothing.
	 *
	 * @return array<string, mixed>
	 */
	private static function describe_day(): array {
		return array(
			'type'    => 'string',
			'pattern' => '^(?:\\d{4}-\\d{2}-\\d{2})?$',
		);
	}

	/**
	 * Saves an order with its lines.
	 *
	 * @param array<string, mixed>      $input   Fields of get_input_fields(). What is missing stays.
	 * @param array<string, mixed>|null $before  The order. Null for a new one.
	 * @param ActionContext             $context Who wants it.
	 * @return array<string, mixed> What describe() says.
	 * @throws ActionException When something is wrong.
	 */
	public function save( array $input, ?array $before, ActionContext $context ): array {
		$settings = $this->settings->read();
		$values   = array_intersect_key( $input, array_flip( array( 'advertiser_id', 'discount_amount' ) ) );
		foreach ( array( 'starts_on', 'ends_on' ) as $field ) {
			if ( isset( $input[ $field ] ) ) {
				$values[ $field ] = '' === $input[ $field ] ? null : $input[ $field ];
			}
		}
		if ( isset( $input['note'] ) ) {
			$values['note'] = sanitize_textarea_field( $input['note'] );
		}
		if ( isset( $input['is_confirmed'] ) ) {
			$values['status'] = $input['is_confirmed'] ? OrderStatus::Confirmed->value : OrderStatus::Draft->value;
		}
		if ( isset( $values['advertiser_id'] ) ) {
			$values['sales_user_id'] = $this->advertisers->find( $values['advertiser_id'], $context->scope )['sales_user_id'];
		}
		$after = $values + ( $before ?? array(
			'starts_on'       => null,
			'ends_on'         => null,
			'discount_amount' => 0,
			'tax_rate'        => $settings['tax_rate'],
		) );
		if ( null !== $after['starts_on'] && null !== $after['ends_on'] && $after['ends_on'] < $after['starts_on'] ) {
			throw ActionException::invalid_input( array( 'ends_on' => esc_html__( 'The end must be after the start.', 'pressylo' ) ) );
		}
		$lines = isset( $input['lines'] ) ? $this->read_lines( $input['lines'], $after['advertiser_id'], $before ) : array();
		$net   = isset( $input['lines'] ) ? array_sum( array_column( $lines, 'amount' ) ) : $before['net_amount'] ?? 0;
		if ( $after['discount_amount'] > $net ) {
			throw ActionException::invalid_input( array( 'discount_amount' => esc_html__( 'The discount is larger than the price.', 'pressylo' ) ) );
		}
		$tax     = Money::take_rate( $net - $after['discount_amount'], $after['tax_rate'] );
		$values += array(
			'net_amount'   => $net,
			'tax_amount'   => $tax,
			'total_amount' => $net - $after['discount_amount'] + $tax,
		);
		if ( $before ) {
			$this->orders->update( $before['id'], $values, $input['version'] );
			$id = $before['id'];
		} else {
			$id = $this->orders->insert(
				$values + $after + array(
					'order_number' => '',
					'currency'     => $settings['currency'],
				),
				$context->actor->user_id
			);
			$this->orders->set_number( $id, current_time( 'Y' ) . '-' . str_pad( (string) $id, 5, '0', STR_PAD_LEFT ) );
		}
		if ( isset( $input['lines'] ) ) {
			$this->save_lines( $id, $lines );
		}
		$order = $this->find( $id, AccessScope::everything() );
		$context->record_change( RecordChange::create( 'ad_order', $id, $order['order_number'], $before ? array_intersect_key( $before, $values ) : array(), $values ) );
		return $this->describe( $order );
	}

	/**
	 * Checks lines.
	 *
	 * @param list<array<string, mixed>> $input         What a person wrote.
	 * @param int                        $advertiser_id Who pays.
	 * @param array<string, mixed>|null  $order         The order. Null for a new one.
	 * @return list<array<string, mixed>>
	 * @throws ActionException When something is wrong.
	 */
	private function read_lines( array $input, int $advertiser_id, ?array $order ): array {
		$known     = $order ? array_column( $this->lines->find_for_order( $order['id'] ), null, 'id' ) : array();
		$billed    = $order ? $this->sum_billed( $order['id'] ) : array();
		$campaigns = array_column( $this->campaigns->find_many( array_values( array_unique( array_filter( array_column( $input, 'campaign_id' ) ) ) ), AccessScope::everything() ), null, 'id' );
		$lines     = array();
		foreach ( $input as $number => $line ) {
			$campaign = $campaigns[ $line['campaign_id'] ?? 0 ] ?? null;
			if ( ! empty( $line['campaign_id'] ) && ( ! $campaign || $campaign['advertiser_id'] !== $advertiser_id || ! in_array( $campaign['order_id'], array( 0, $order['id'] ?? 0 ), true ) ) ) {
				throw ActionException::invalid_input( array( 'lines' => esc_html__( 'This campaign belongs to another advertiser or order.', 'pressylo' ) ) );
			}
			$id     = isset( $known[ $line['id'] ?? 0 ] ) ? $line['id'] : 0;
			$model  = OrderLineType::Campaign->value === $line['line_type'] && $campaign ? $line['price_model'] : PriceModel::Fixed->value;
			$amount = PriceModel::Cpm->value === $model ? intdiv( $line['quantity'] * $line['unit_amount'], 1000 ) : $line['quantity'] * $line['unit_amount'];
			if ( $amount < ( $billed[ $id ] ?? 0 ) ) {
				throw ActionException::invalid_input( array( 'lines' => esc_html__( 'More was billed already than this line would cost.', 'pressylo' ) ) );
			}
			$lines[] = array(
				'id'          => $id,
				'position'    => $number,
				'line_type'   => $line['line_type'],
				'label'       => sanitize_text_field( $line['label'] ),
				'campaign_id' => $campaign['id'] ?? 0,
				'price_model' => $model,
				'quantity'    => $line['quantity'],
				'unit_amount' => $line['unit_amount'],
				'amount'      => $amount,
			);
		}
		$gone = array_diff( array_keys( $known ), array_column( $lines, 'id' ) );
		if ( array_filter( array_intersect_key( $billed, array_flip( $gone ) ) ) ) {
			throw ActionException::invalid_input( array( 'lines' => esc_html__( 'A line that was billed must stay.', 'pressylo' ) ) );
		}
		return $lines;
	}

	/**
	 * Saves lines and connects their campaigns.
	 *
	 * @param int                        $order_id The order.
	 * @param list<array<string, mixed>> $lines    Checked lines.
	 */
	private function save_lines( int $order_id, array $lines ): void {
		foreach ( $this->lines->find_for_order( $order_id ) as $old ) {
			if ( ! in_array( $old['id'], array_column( $lines, 'id' ), true ) ) {
				$this->lines->remove( $old['id'] );
			}
		}
		foreach ( $lines as $line ) {
			$this->lines->save( $line['id'], array( 'order_id' => $order_id ) + array_diff_key( $line, array( 'id' => true ) ) );
		}
		$this->campaigns->connect_order( $order_id, array_values( array_filter( array_column( $lines, 'campaign_id' ) ) ) );
	}

	/**
	 * What was billed of each line, credits taken off.
	 *
	 * @param int $order_id The order.
	 * @return array<int, int> Amounts by line.
	 */
	public function sum_billed( int $order_id ): array {
		$billed = array();
		foreach ( $this->invoices->find_for_order( $order_id ) as $invoice ) {
			foreach ( InvoiceStatus::Cancelled->value === $invoice['status'] ? array() : $invoice['invoice_lines'] as $line ) {
				$billed[ $line['line_id'] ] = ( $billed[ $line['line_id'] ] ?? 0 ) + $line['amount'];
			}
		}
		return $billed;
	}

	/**
	 * What can be billed now. Views and clicks only as far as they were
	 * delivered, and never more than was ordered.
	 *
	 * @param array<string, mixed> $order The order.
	 * @return list<array{line_id: int, line_type: string, campaign_id: int, label: string, price_model: string, quantity: int, unit_amount: int, amount: int}>
	 */
	public function find_open_lines( array $order ): array {
		$billed    = $this->sum_billed( $order['id'] );
		$lines     = $this->lines->find_for_order( $order['id'] );
		$campaigns = array_column( $this->campaigns->find_many( array_values( array_filter( array_column( $lines, 'campaign_id' ) ) ), AccessScope::everything() ), null, 'id' );
		$open      = array();
		foreach ( $lines as $line ) {
			$campaign  = $campaigns[ $line['campaign_id'] ] ?? array(
				'delivered_impressions' => 0,
				'delivered_clicks'      => 0,
			);
			$delivered = PriceModel::Fixed->value === $line['price_model'] ? $line['amount'] : min(
				$line['amount'],
				Campaigns::get_spent_amount(
					array(
						'price_model' => $line['price_model'],
						'unit_amount' => $line['unit_amount'],
					) + $campaign
				)
			);
			$amount    = $delivered - ( $billed[ $line['id'] ] ?? 0 );
			if ( $amount > 0 ) {
				$open[] = array(
					'line_id'     => $line['id'],
					'line_type'   => $line['line_type'],
					'campaign_id' => $line['campaign_id'],
					'label'       => $line['label'],
					'price_model' => $line['price_model'],
					'quantity'    => $line['quantity'],
					'unit_amount' => $line['unit_amount'],
					'amount'      => $amount,
				);
			}
		}
		return $open;
	}

	/**
	 * Schema of an order in a list.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		$text   = array( 'type' => 'string' );
		$number = array( 'type' => 'integer' );
		$day    = array( 'type' => array( 'string', 'null' ) );
		return array(
			'id'              => $number,
			'version'         => $number,
			'order_number'    => $text,
			'advertiser_id'   => $number,
			'advertiser_name' => $text,
			'sales_name'      => $text,
			'status'          => InputFields::choice( array_column( OrderStatus::cases(), 'value' ) ),
			'starts_on'       => $day,
			'ends_on'         => $day,
			'currency'        => $text,
			'net_amount'      => $number,
			'discount_amount' => $number,
			'tax_rate'        => $number,
			'tax_amount'      => $number,
			'total_amount'    => $number,
			'note'            => $text,
			'created_at'      => $text,
		);
	}

	/**
	 * Schema of an order with everything.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_all_fields(): array {
		$text   = array( 'type' => 'string' );
		$number = array( 'type' => 'integer' );
		return self::get_fields() + array(
			'lines'       => InputFields::describe_list(
				array(
					'id'            => $number,
					'line_type'     => InputFields::choice( array_column( OrderLineType::cases(), 'value' ) ),
					'label'         => $text,
					'campaign_id'   => $number,
					'campaign_name' => $text,
					'price_model'   => InputFields::choice( array_column( PriceModel::cases(), 'value' ) ),
					'quantity'      => $number,
					'unit_amount'   => $number,
					'amount'        => $number,
					'billed_amount' => $number,
				)
			),
			'open_amount' => $number,
		);
	}

	/**
	 * What people see of some orders.
	 *
	 * @param list<array<string, mixed>> $rows The orders.
	 * @return list<array<string, mixed>>
	 */
	public function describe_many( array $rows ): array {
		$names = $this->advertisers->get_names( array_column( $rows, 'advertiser_id' ) );
		return array_map(
			static fn( array $row ): array => array(
				'version'         => $row['lock_version'],
				'advertiser_name' => $names[ $row['advertiser_id'] ] ?? '',
				'sales_name'      => $row['sales_user_id'] ? StaffAccounts::get_name( $row['sales_user_id'] ) : '',
			) + array_intersect_key( $row, self::get_fields() ),
			$rows
		);
	}

	/**
	 * What people see of one order.
	 *
	 * @param array<string, mixed> $row The order.
	 * @return array<string, mixed>
	 */
	public function describe( array $row ): array {
		$lines     = $this->lines->find_for_order( $row['id'] );
		$billed    = $this->sum_billed( $row['id'] );
		$campaigns = array_column( $this->campaigns->find_many( array_values( array_filter( array_column( $lines, 'campaign_id' ) ) ), AccessScope::everything() ), 'name', 'id' );
		return $this->describe_many( array( $row ) )[0] + array(
			'lines'       => array_map(
				static fn( array $line ): array => array_diff_key( $line, array_flip( array( 'order_id', 'position' ) ) ) + array(
					'campaign_name' => $campaigns[ $line['campaign_id'] ] ?? '',
					'billed_amount' => $billed[ $line['id'] ] ?? 0,
				),
				$lines
			),
			'open_amount' => array_sum( array_column( $this->find_open_lines( $row ), 'amount' ) ),
		);
	}
}
