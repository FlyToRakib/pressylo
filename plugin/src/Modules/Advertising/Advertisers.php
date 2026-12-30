<?php
/**
 * Companies that buy ads.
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

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Salespeople see only their own.
 */
final class Advertisers {

	/**
	 * What is needed.
	 *
	 * @param AdvertiserRepository $advertisers The companies.
	 * @param CampaignRepository   $campaigns   What they booked.
	 * @param CreativeRepository   $creatives   Their ads.
	 * @param AdOrderRepository    $orders      Their orders.
	 * @param AdInvoiceRepository  $invoices    Their bills.
	 */
	public function __construct(
		private readonly AdvertiserRepository $advertisers,
		private readonly CampaignRepository $campaigns,
		private readonly CreativeRepository $creatives,
		private readonly AdOrderRepository $orders,
		private readonly AdInvoiceRepository $invoices,
	) {
	}

	/**
	 * One of them.
	 *
	 * @param int         $id    Its id.
	 * @param AccessScope $scope What the person may see.
	 * @return array<string, mixed>
	 * @throws ActionException When it does not exist.
	 */
	public function find( int $id, AccessScope $scope ): array {
		return $this->advertisers->find( $id, $scope ) ?? throw ActionException::not_found();
	}

	/**
	 * Names of some companies.
	 *
	 * @param list<int> $ids Their ids.
	 * @return array<int, string>
	 */
	public function get_names( array $ids ): array {
		return array_column( $this->advertisers->find_many( array_values( array_unique( array_filter( $ids ) ) ), AccessScope::everything() ), 'name', 'id' );
	}

	/**
	 * Fields that a person fills in.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_input_fields(): array {
		return array(
			'name'          => InputFields::text( 190, 1 ),
			'category'      => array( 'default' => AdvertiserCategory::General->value ) + InputFields::choice( array_column( AdvertiserCategory::cases(), 'value' ) ),
			'contact_name'  => InputFields::text( 190 ),
			'email'         => InputFields::text( 190 ),
			'phone'         => InputFields::text( 40 ),
			'address'       => InputFields::text( 500 ),
			'tax_number'    => InputFields::text( 60 ),
			'sales_user_id' => InputFields::id( 0 ),
			'is_active'     => array( 'default' => true ) + InputFields::flag(),
			'gets_report'   => InputFields::flag(),
		);
	}

	/**
	 * Schema of a company.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		$text = array( 'type' => 'string' );
		return array(
			'id'            => array( 'type' => 'integer' ),
			'version'       => array( 'type' => 'integer' ),
			'name'          => $text,
			'category'      => InputFields::choice( array_column( AdvertiserCategory::cases(), 'value' ) ),
			'contact_name'  => $text,
			'email'         => $text,
			'phone'         => $text,
			'address'       => $text,
			'tax_number'    => $text,
			'sales_user_id' => array( 'type' => 'integer' ),
			'sales_name'    => $text,
			'is_active'     => InputFields::flag(),
			'gets_report'   => InputFields::flag(),
		);
	}

	/**
	 * What people see of a company.
	 *
	 * @param array<string, mixed> $row The company.
	 * @return array<string, mixed>
	 */
	public static function describe( array $row ): array {
		return array(
			'version'    => $row['lock_version'],
			'sales_name' => $row['sales_user_id'] ? StaffAccounts::get_name( $row['sales_user_id'] ) : '',
		) + array_intersect_key( $row, self::get_fields() );
	}

	/**
	 * Checks what a person filled in.
	 *
	 * @param array<string, mixed> $input   Fields of get_input_fields(). What is missing is left out.
	 * @param ActionContext        $context Who wants it.
	 * @return array<string, mixed>
	 * @throws ActionException When something is wrong.
	 */
	public function read( array $input, ActionContext $context ): array {
		$values = array_intersect_key( $input, self::get_input_fields() );
		foreach ( array_intersect_key( $values, array_flip( array( 'name', 'contact_name', 'phone', 'tax_number' ) ) ) as $field => $text ) {
			$values[ $field ] = sanitize_text_field( $text );
		}
		if ( isset( $values['address'] ) ) {
			$values['address'] = sanitize_textarea_field( $values['address'] );
		}
		if ( '' === ( $values['name'] ?? 'x' ) ) {
			throw ActionException::invalid_input( array( 'name' => esc_html__( 'Please enter the name.', 'pressylo' ) ) );
		}
		if ( isset( $values['email'] ) ) {
			$values['email'] = trim( $values['email'] );
			if ( '' !== $values['email'] && ! is_email( $values['email'] ) ) {
				throw ActionException::invalid_input( array( 'email' => esc_html__( 'This is no email address.', 'pressylo' ) ) );
			}
		}
		if ( ! $context->scope->is_everything ) {
			// Who sees only own companies cannot give one away.
			$values['sales_user_id'] = $context->actor->user_id;
		} elseif ( ! empty( $values['sales_user_id'] ) && ! get_userdata( $values['sales_user_id'] ) ) {
			throw ActionException::invalid_input( array( 'sales_user_id' => esc_html__( 'This person does not exist any more.', 'pressylo' ) ) );
		}
		return $values;
	}

	/**
	 * Gives everything of a company to its new salesperson.
	 *
	 * @param int $id      The company.
	 * @param int $user_id The salesperson.
	 */
	public function change_sales_person( int $id, int $user_id ): void {
		$this->campaigns->change_sales_person( $id, $user_id );
		$this->creatives->change_sales_person( $id, $user_id );
		$this->orders->change_sales_person( $id, $user_id );
		$this->invoices->change_sales_person( $id, $user_id );
	}
}
