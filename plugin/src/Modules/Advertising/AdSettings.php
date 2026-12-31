<?php
/**
 * Settings of advertising.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

use Pressylo\Extension\SettingsSection;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Settings\SettingsRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One switch stops all ads at once.
 */
final class AdSettings {

	public const SECTION = 'advertising';
	private const LABELS = array( 'advertisements', 'sponsored_links' );

	/**
	 * What is needed.
	 *
	 * @param SettingsRepository $settings All settings.
	 */
	public function __construct( private readonly SettingsRepository $settings ) {
	}

	/**
	 * Schema of a price.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_price_fields(): array {
		return array(
			'line_type'   => InputFields::choice( array_column( OrderLineType::cases(), 'value' ) ),
			'label'       => InputFields::text( 190, 1 ),
			'price_model' => InputFields::choice( array_column( PriceModel::cases(), 'value' ) ),
			// In hundredths.
			'unit_amount' => array(
				'type'    => 'integer',
				'minimum' => 0,
				'maximum' => 100000000000,
			),
		);
	}

	/**
	 * Schema of a discount.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_discount_fields(): array {
		return array(
			'from_amount' => array(
				'type'    => 'integer',
				'minimum' => 0,
				'maximum' => 100000000000,
			),
			// Hundredths of a percent.
			'rate'        => array(
				'type'    => 'integer',
				'minimum' => 1,
				'maximum' => 10000,
			),
		);
	}

	/**
	 * Describes them.
	 */
	public static function describe_section(): SettingsSection {
		$number = static fn( int $least, int $most, int $usual ): array => array(
			'type'    => 'integer',
			'minimum' => $least,
			'maximum' => $most,
			'default' => $usual,
		);
		return new SettingsSection(
			self::SECTION,
			__( 'Advertising', 'pressylo' ),
			'advertising',
			'manage_ad_slots',
			InputFields::describe(
				array(
					'is_active'            => array( 'default' => true ) + InputFields::flag(),
					'label'                => array( 'default' => self::LABELS[0] ) + InputFields::choice( self::LABELS ),
					'refused_categories'   => array(
						'type'        => 'array',
						'items'       => InputFields::choice( array_column( AdvertiserCategory::cases(), 'value' ) ),
						'uniqueItems' => true,
						'default'     => array(),
					),
					// For places where only some ads or none are wanted.
					'own_only_section_ids' => InputFields::ids( 200 ),
					'no_ads_section_ids'   => InputFields::ids( 200 ),
					'network_consent'      => array( 'default' => 'wait' ) + InputFields::choice( array( 'wait', 'not_needed' ) ),
					'is_personal'          => InputFields::flag(),
					'age_treatment'        => array( 'default' => 'none' ) + InputFields::choice( array( 'none', 'child', 'teen' ) ),
					'has_auto_ads'         => InputFields::flag(),
					'image_kilobytes'      => $number( 50, 1000, 200 ),
					// The limits keep more text than ads on a page.
					'paragraphs_before'    => $number( 2, 10, 3 ),
					'words_before'         => $number( 100, 1000, 150 ),
					'words_between'        => $number( 200, 2000, 300 ),
					'most_in_article'      => $number( 0, 5, 5 ),
					'currency'             => array(
						'pattern' => '^[A-Z]{3}$',
						'default' => 'USD',
					) + InputFields::text( 3, 3 ),
					'tax_name'             => InputFields::text( 40 ),
					// Hundredths of a percent.
					'tax_rate'             => $number( 0, 5000, 0 ),
					'invoice_prefix'       => array(
						'pattern' => '^[A-Za-z0-9/_-]*$',
						'default' => 'INV-',
					) + InputFields::text( 12 ),
					'days_to_pay'          => $number( 0, 120, 30 ),
					// Each new invoice goes to the advertiser at once.
					'sends_invoices'       => InputFields::flag(),
					'invoice_note'         => InputFields::text( 1000 ),
					'prices'               => array(
						'type'     => 'array',
						'items'    => InputFields::describe( self::get_price_fields() ),
						'maxItems' => 100,
						'default'  => array(),
					),
					'discounts'            => array(
						'type'     => 'array',
						'items'    => InputFields::describe( self::get_discount_fields() ),
						'maxItems' => 10,
						'default'  => array(),
					),
				),
				array()
			)
		);
	}

	/**
	 * All of them.
	 *
	 * @return array{is_active: bool, label: string, refused_categories: list<string>, own_only_section_ids: list<int>, no_ads_section_ids: list<int>, network_consent: string, is_personal: bool, age_treatment: string, has_auto_ads: bool, image_kilobytes: int, paragraphs_before: int, words_before: int, words_between: int, most_in_article: int, currency: string, tax_name: string, tax_rate: int, invoice_prefix: string, days_to_pay: int, invoice_note: string, sends_invoices: bool, prices: list<array{line_type: string, label: string, price_model: string, unit_amount: int}>, discounts: list<array{from_amount: int, rate: int}>}
	 */
	public function read(): array {
		/**
		 * As the schema above says.
		 *
		 * @var array{is_active: bool, label: string, refused_categories: list<string>, own_only_section_ids: list<int>, no_ads_section_ids: list<int>, network_consent: string, is_personal: bool, age_treatment: string, has_auto_ads: bool, image_kilobytes: int, paragraphs_before: int, words_before: int, words_between: int, most_in_article: int, currency: string, tax_name: string, tax_rate: int, invoice_prefix: string, days_to_pay: int, invoice_note: string, sends_invoices: bool, prices: list<array{line_type: string, label: string, price_model: string, unit_amount: int}>, discounts: list<array{from_amount: int, rate: int}>} $values
		 */
		$values = $this->settings->get( self::SECTION );
		return $values;
	}

	/**
	 * Word above every ad. Google allows only these two.
	 */
	public function get_label(): string {
		return self::LABELS[1] === $this->read()['label'] ? __( 'Sponsored links', 'pressylo' ) : __( 'Advertisements', 'pressylo' );
	}
}
