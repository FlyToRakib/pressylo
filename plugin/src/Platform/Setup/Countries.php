<?php
/**
 * What is usual in each country.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Setup;

use DateTimeZone;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Time zone, currency and the form of a date. The app knows the names of the
 * countries in each language.
 */
final class Countries {

	/**
	 * Countries by their currency, with the codes of ISO 3166 and ISO 4217.
	 */
	private const CURRENCIES = array(
		'AED' => 'AE',
		'AFN' => 'AF',
		'ALL' => 'AL',
		'AMD' => 'AM',
		'AOA' => 'AO',
		'ARS' => 'AR',
		'AUD' => 'AU KI NR TV',
		'AWG' => 'AW',
		'AZN' => 'AZ',
		'BAM' => 'BA',
		'BBD' => 'BB',
		'BDT' => 'BD',
		'BHD' => 'BH',
		'BIF' => 'BI',
		'BMD' => 'BM',
		'BND' => 'BN',
		'BOB' => 'BO',
		'BRL' => 'BR',
		'BSD' => 'BS',
		'BTN' => 'BT',
		'BWP' => 'BW',
		'BYN' => 'BY',
		'BZD' => 'BZ',
		'CAD' => 'CA',
		'CDF' => 'CD',
		'CHF' => 'CH LI',
		'CLP' => 'CL',
		'CNY' => 'CN',
		'COP' => 'CO',
		'CRC' => 'CR',
		'CUP' => 'CU',
		'CVE' => 'CV',
		'CZK' => 'CZ',
		'DJF' => 'DJ',
		'DKK' => 'DK FO GL',
		'DOP' => 'DO',
		'DZD' => 'DZ',
		'EGP' => 'EG',
		'ERN' => 'ER',
		'ETB' => 'ET',
		'EUR' => 'AD AT BE BG CY DE EE ES FI FR GF GP GR HR IE IT LT LU LV MC ME MQ MT NL PT RE SI SK SM VA XK YT',
		'FJD' => 'FJ',
		'GBP' => 'GB GG IM JE',
		'GEL' => 'GE',
		'GHS' => 'GH',
		'GIP' => 'GI',
		'GMD' => 'GM',
		'GNF' => 'GN',
		'GTQ' => 'GT',
		'GYD' => 'GY',
		'HKD' => 'HK',
		'HNL' => 'HN',
		'HTG' => 'HT',
		'HUF' => 'HU',
		'IDR' => 'ID',
		'ILS' => 'IL PS',
		'INR' => 'IN',
		'IQD' => 'IQ',
		'IRR' => 'IR',
		'ISK' => 'IS',
		'JMD' => 'JM',
		'JOD' => 'JO',
		'JPY' => 'JP',
		'KES' => 'KE',
		'KGS' => 'KG',
		'KHR' => 'KH',
		'KMF' => 'KM',
		'KPW' => 'KP',
		'KRW' => 'KR',
		'KWD' => 'KW',
		'KYD' => 'KY',
		'KZT' => 'KZ',
		'LAK' => 'LA',
		'LBP' => 'LB',
		'LKR' => 'LK',
		'LRD' => 'LR',
		'LSL' => 'LS',
		'LYD' => 'LY',
		'MAD' => 'MA',
		'MDL' => 'MD',
		'MGA' => 'MG',
		'MKD' => 'MK',
		'MMK' => 'MM',
		'MNT' => 'MN',
		'MOP' => 'MO',
		'MRU' => 'MR',
		'MUR' => 'MU',
		'MVR' => 'MV',
		'MWK' => 'MW',
		'MXN' => 'MX',
		'MYR' => 'MY',
		'MZN' => 'MZ',
		'NAD' => 'NA',
		'NGN' => 'NG',
		'NIO' => 'NI',
		'NOK' => 'NO',
		'NPR' => 'NP',
		'NZD' => 'NZ CK',
		'OMR' => 'OM',
		'PAB' => 'PA',
		'PEN' => 'PE',
		'PGK' => 'PG',
		'PHP' => 'PH',
		'PKR' => 'PK',
		'PLN' => 'PL',
		'PYG' => 'PY',
		'QAR' => 'QA',
		'RON' => 'RO',
		'RSD' => 'RS',
		'RUB' => 'RU',
		'RWF' => 'RW',
		'SAR' => 'SA',
		'SBD' => 'SB',
		'SCR' => 'SC',
		'SDG' => 'SD',
		'SEK' => 'SE',
		'SGD' => 'SG',
		'SLE' => 'SL',
		'SOS' => 'SO',
		'SRD' => 'SR',
		'SSP' => 'SS',
		'STN' => 'ST',
		'SYP' => 'SY',
		'SZL' => 'SZ',
		'THB' => 'TH',
		'TJS' => 'TJ',
		'TMT' => 'TM',
		'TND' => 'TN',
		'TOP' => 'TO',
		'TRY' => 'TR',
		'TTD' => 'TT',
		'TWD' => 'TW',
		'TZS' => 'TZ',
		'UAH' => 'UA',
		'UGX' => 'UG',
		'USD' => 'US EC FM GU MH PR PW SV TL VG VI',
		'UYU' => 'UY',
		'UZS' => 'UZ',
		'VES' => 'VE',
		'VND' => 'VN',
		'VUV' => 'VU',
		'WST' => 'WS',
		'XAF' => 'CF CG CM GA GQ TD',
		'XCD' => 'AG DM GD KN LC VC',
		'XCG' => 'CW SX',
		'XOF' => 'BF BJ CI GW ML NE SN TG',
		'XPF' => 'NC PF WF',
		'YER' => 'YE',
		'ZAR' => 'ZA',
		'ZMW' => 'ZM',
		'ZWG' => 'ZW',
	);

	private const MONTH_FIRST    = array( 'US', 'PH', 'PR', 'GU', 'FM', 'MH', 'PW', 'VI' );
	private const YEAR_FIRST     = array( 'CN', 'JP', 'KR', 'KP', 'TW', 'HU', 'LT', 'MN' );
	private const TWELVE_HOURS   = array( 'US', 'CA', 'AU', 'NZ', 'IN', 'PK', 'BD', 'PH', 'EG', 'SA', 'AE', 'KW', 'QA', 'BH', 'OM', 'JO', 'MY', 'LK', 'NP', 'PR', 'GU', 'JM' );
	private const SUNDAY_FIRST   = array( 'US', 'CA', 'MX', 'BR', 'JP', 'KR', 'TW', 'HK', 'IN', 'BD', 'PK', 'NP', 'PH', 'ID', 'TH', 'IL', 'SA', 'ZA', 'KE', 'CO', 'PE', 'VE', 'PR', 'SG', 'AU' );
	private const SATURDAY_FIRST = array( 'AE', 'AF', 'BH', 'DZ', 'EG', 'IQ', 'IR', 'JO', 'KW', 'LY', 'OM', 'QA', 'SD', 'SY', 'YE' );

	/**
	 * All countries.
	 *
	 * @return list<array{code: string, currency: string, time_zones: list<string>}>
	 */
	public static function get_all(): array {
		$countries = array();
		foreach ( self::CURRENCIES as $currency => $codes ) {
			foreach ( explode( ' ', $codes ) as $code ) {
				$countries[] = array(
					'code'       => $code,
					'currency'   => $currency,
					'time_zones' => self::get_time_zones( $code ),
				);
			}
		}
		return $countries;
	}

	/**
	 * Whether there is such a country.
	 *
	 * @param string $code Two letters.
	 */
	public static function has( string $code ): bool {
		return in_array( $code, explode( ' ', implode( ' ', self::CURRENCIES ) ), true );
	}

	/**
	 * Settings of WordPress for a country.
	 *
	 * @param string $code      Two letters.
	 * @param string $time_zone The chosen one. Another one than a zone of the country is not taken.
	 * @return array<string, string|int> By the name of the option.
	 */
	public static function get_options( string $code, string $time_zone ): array {
		$zones = self::get_time_zones( $code );
		$zone  = in_array( $time_zone, $zones, true ) ? $time_zone : ( $zones[0] ?? '' );
		return ( '' === $zone ? array() : array( 'timezone_string' => $zone ) ) + array(
			'date_format'   => match ( true ) {
				in_array( $code, self::MONTH_FIRST, true ) => 'F j, Y',
				in_array( $code, self::YEAR_FIRST, true )  => 'Y-m-d',
				default                                    => 'j F Y',
			},
			'time_format'   => in_array( $code, self::TWELVE_HOURS, true ) ? 'g:i a' : 'H:i',
			'start_of_week' => match ( true ) {
				in_array( $code, self::SUNDAY_FIRST, true )   => 0,
				in_array( $code, self::SATURDAY_FIRST, true ) => 6,
				default                                       => 1,
			},
		);
	}

	/**
	 * Time zones of a country.
	 *
	 * @param string $code Two letters.
	 * @return list<string>
	 */
	private static function get_time_zones( string $code ): array {
		// Kosovo has no code of its own in the list of time zones.
		return 'XK' === $code ? array( 'Europe/Belgrade' ) : array_values( DateTimeZone::listIdentifiers( DateTimeZone::PER_COUNTRY, $code ) );
	}
}
