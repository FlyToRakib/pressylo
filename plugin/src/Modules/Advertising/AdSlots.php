<?php
/**
 * All places for ads.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Theme\ThemeSupport;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Those of the theme, those of the plugin and those that the ad team made.
 */
final class AdSlots {

	public const DEVICES = array( 'phone', 'tablet', 'desktop' );

	/**
	 * Places of the page while it is made.
	 *
	 * @var array<string, array<string, mixed>>|null
	 */
	private ?array $slots = null;

	/**
	 * What is needed.
	 *
	 * @param AdSlotRepository $rows What was changed.
	 */
	public function __construct( private readonly AdSlotRepository $rows ) {
	}

	/**
	 * All places.
	 *
	 * @return array<string, array<string, mixed>> By key: "id", "key", "name", "origin", "sizes", "largest", "is_active", "is_exclusive", "rate_amount", "rate_model" and "version".
	 */
	public function get_all(): array {
		if ( null !== $this->slots ) {
			return $this->slots;
		}
		$rows  = $this->rows->find_all();
		$slots = array();
		foreach ( self::get_declared() as $key => $declared ) {
			$row           = $rows[ $key ] ?? null;
			$slots[ $key ] = array(
				'id'           => $row['id'] ?? 0,
				'key'          => $key,
				'name'         => $declared['label'],
				'origin'       => $declared['origin'],
				'sizes'        => $row ? self::read_sizes( $row['sizes'], $declared['largest'] ) : $declared['sizes'],
				'largest'      => $declared['largest'],
				'is_active'    => $row['is_active'] ?? $declared['is_active'],
				'is_exclusive' => $row['is_exclusive'] ?? false,
				'rate_amount'  => $row['rate_amount'] ?? 0,
				'rate_model'   => $row['rate_model'] ?? PriceModel::Fixed->value,
				'version'      => $row['lock_version'] ?? 0,
			);
		}
		foreach ( array_filter( $rows, static fn( array $row ): bool => $row['is_own'] && ! isset( $slots[ $row['slot_key'] ] ) ) as $key => $row ) {
			$largest       = array_fill_keys( self::DEVICES, '1280x600' );
			$slots[ $key ] = array(
				'id'           => $row['id'] ?? 0,
				'key'          => $key,
				'name'         => $row['name'],
				'origin'       => 'own',
				'sizes'        => self::read_sizes( $row['sizes'], $largest ),
				'largest'      => $largest,
				'is_active'    => $row['is_active'],
				'is_exclusive' => $row['is_exclusive'],
				'rate_amount'  => $row['rate_amount'],
				'rate_model'   => $row['rate_model'],
				'version'      => $row['lock_version'],
			);
		}
		$this->slots = $slots;
		return $slots;
	}

	/**
	 * One place.
	 *
	 * @param string $key Its key.
	 * @return array<string, mixed>|null
	 */
	public function find( string $key ): ?array {
		return $this->get_all()[ $key ] ?? null;
	}

	/**
	 * An own place by its number, for the block.
	 *
	 * @param int $id Its number.
	 */
	public function find_key( int $id ): string {
		return (string) ( array_column( $this->get_all(), 'key', 'id' )[ $id ] ?? '' );
	}

	/**
	 * Reads them again after a change.
	 */
	public function forget(): void {
		$this->slots = null;
	}

	/**
	 * Schema of a place.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		$text = array( 'type' => 'string' );
		return array(
			'id'           => array( 'type' => 'integer' ),
			'key'          => $text,
			'name'         => $text,
			'origin'       => InputFields::choice( array( 'theme', 'plugin', 'own' ) ),
			'sizes'        => self::describe_sizes(),
			'largest'      => InputFields::describe( array_fill_keys( self::DEVICES, $text ) ),
			'is_active'    => InputFields::flag(),
			'is_exclusive' => InputFields::flag(),
			'rate_amount'  => array( 'type' => 'integer' ),
			'rate_model'   => InputFields::choice( array_column( PriceModel::cases(), 'value' ) ),
			'version'      => array( 'type' => 'integer' ),
		);
	}

	/**
	 * Schema of the sizes of a place.
	 *
	 * @return array<string, mixed>
	 */
	public static function describe_sizes(): array {
		return InputFields::describe(
			array_fill_keys(
				self::DEVICES,
				array(
					'type'        => 'array',
					'items'       => array( 'pattern' => '^\\d{2,4}x\\d{2,3}$' ) + InputFields::text( 8, 5 ),
					'maxItems'    => 12,
					'uniqueItems' => true,
				)
			)
		);
	}

	/**
	 * Checks sizes that a person chose.
	 *
	 * @param array<string, list<string>> $sizes   By device.
	 * @param array<string, string>       $largest By device. Empty when the place does not exist there.
	 * @return array<string, list<string>>
	 * @throws ActionException When one is too large.
	 */
	public static function check_sizes( array $sizes, array $largest ): array {
		foreach ( self::DEVICES as $device ) {
			$most = AdSize::read( $largest[ $device ] );
			foreach ( $sizes[ $device ] as $text ) {
				$size = AdSize::read( $text );
				if ( ! $size || ! $most || ! $size->fits_into( $most ) ) {
					/* translators: 1: chosen size, 2: largest possible size, e.g. 970x250. */
					$words = $most ? sprintf( __( '%1$s does not fit here. The largest possible size is %2$s.', 'pressylo' ), $text, $largest[ $device ] ) : __( 'This place does not exist on this kind of device.', 'pressylo' );
					throw ActionException::invalid_input( array( 'sizes' => esc_html( $words ) ) );
				}
			}
		}
		return array_map( array_values( ... ), array_intersect_key( $sizes, array_flip( self::DEVICES ) ) );
	}

	/**
	 * Sizes from the table that still fit into the theme.
	 *
	 * @param mixed                 $sizes   By device.
	 * @param array<string, string> $largest By device.
	 * @return array<string, list<string>>
	 */
	private static function read_sizes( mixed $sizes, array $largest ): array {
		$found = array();
		foreach ( self::DEVICES as $device ) {
			$most             = AdSize::read( $largest[ $device ] );
			$wanted           = is_array( $sizes ) && is_array( $sizes[ $device ] ?? null ) ? array_filter( $sizes[ $device ], is_string( ... ) ) : array();
			$found[ $device ] = $most ? array_values( array_filter( $wanted, static fn( string $text ): bool => (bool) AdSize::read( $text )?->fits_into( $most ) ) ) : array();
		}
		return $found;
	}

	/**
	 * What the theme declares. Other themes get the places in the text.
	 *
	 * @return array<string, array{label: string, origin: string, sizes: array<string, list<string>>, largest: array<string, string>, is_active: bool}>
	 */
	private static function get_declared(): array {
		$declared = ThemeSupport::get_ad_slots();
		$slots    = array();
		/**
		 * Places that are not on a page of the website, e.g. in a newsletter.
		 *
		 * @since 0.1.0
		 *
		 * @param array<string, array<string, mixed>> $extra As a theme declares them.
		 */
		$extra = apply_filters( 'pressylo_extra_ad_slots', array() );
		foreach ( ( $declared ? $declared : self::get_usual() ) + ( is_array( $extra ) ? $extra : array() ) as $key => $slot ) {
			$largest       = array_fill_keys( self::DEVICES, '' );
			$largest       = array_merge( $largest, array_intersect_key( array_map( strval( ... ), (array) ( $slot['largest'] ?? array() ) ), $largest ) );
			$slots[ $key ] = array(
				'label'     => (string) ( $slot['label'] ?? $key ),
				'origin'    => isset( $declared[ $key ] ) ? 'theme' : 'plugin',
				'sizes'     => self::read_sizes( $slot['sizes'] ?? array(), $largest ),
				'largest'   => $largest,
				'is_active' => (bool) ( $slot['is_active'] ?? true ),
			);
		}
		return $slots;
	}

	/**
	 * Places that work in every theme.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private static function get_usual(): array {
		$sizes = array(
			'sizes'   => array(
				'phone'   => array( '300x250' ),
				'tablet'  => array( '300x250', '336x280' ),
				'desktop' => array( '300x250', '336x280' ),
			),
			'largest' => array_fill_keys( self::DEVICES, '336x280' ),
		);
		return array(
			'article_inline' => array( 'label' => __( 'Between paragraphs', 'pressylo' ) ) + $sizes,
			'article_end'    => array( 'label' => __( 'After the text', 'pressylo' ) ) + $sizes,
		);
	}
}
