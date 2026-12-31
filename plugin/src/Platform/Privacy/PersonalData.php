<?php
/**
 * Our data in the privacy tools of WordPress.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Privacy;

use Closure;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For "Export personal data" and "Erase personal data" in WordPress.
 */
final class PersonalData {

	/**
	 * Adds one kind of records.
	 *
	 * @param string                                                             $key    Unique name, e.g. "pressylo-news-tips".
	 * @param callable(): string                                                 $label  Name that people see. Asked when WordPress has loaded its words.
	 * @param Closure(string): list<array{id: int, data: array<string, string>}> $find   All records of an email address. "data" has the values by their names.
	 * @param Closure(int): void                                                 $remove Removes one record.
	 */
	public static function register( string $key, callable $label, Closure $find, Closure $remove ): void {
		add_filter(
			'wp_privacy_personal_data_exporters',
			static fn( array $known ): array => $known + array(
				$key => array(
					'exporter_friendly_name' => $label(),
					'callback'               => static fn( string $email ): array => array(
						'data' => array_map( static fn( array $record ): array => self::describe( $key, $label(), $record ), $find( $email ) ),
						'done' => true,
					),
				),
			)
		);
		add_filter(
			'wp_privacy_personal_data_erasers',
			static fn( array $known ): array => $known + array(
				$key => array(
					'eraser_friendly_name' => $label(),
					'callback'             => static function ( string $email ) use ( $find, $remove ): array {
						$ids = array_column( $find( $email ), 'id' );
						array_map( $remove, $ids );
						return array(
							'items_removed'  => array() !== $ids,
							'items_retained' => false,
							'messages'       => array(),
							'done'           => true,
						);
					},
				),
			)
		);
	}

	/**
	 * Whether a text of a person has an email address, not only as a part of another one.
	 *
	 * @param string $text  What the person wrote.
	 * @param string $email The address.
	 */
	public static function has_address( string $text, string $email ): bool {
		return 1 === preg_match( '/(?<![\w.+-])' . preg_quote( trim( $email ), '/' ) . '(?![\w-]|\.\w)/iu', $text );
	}

	/**
	 * A record as WordPress wants it.
	 *
	 * @param string                                      $key    Unique name.
	 * @param string                                      $label  Name that people see.
	 * @param array{id: int, data: array<string, string>} $record The record.
	 * @return array<string, mixed>
	 */
	private static function describe( string $key, string $label, array $record ): array {
		$values = array();
		foreach ( $record['data'] as $name => $value ) {
			$values[] = array(
				'name'  => $name,
				'value' => $value,
			);
		}
		return array(
			'group_id'    => $key,
			'group_label' => $label,
			'item_id'     => "{$key}-{$record['id']}",
			'data'        => $values,
		);
	}
}
