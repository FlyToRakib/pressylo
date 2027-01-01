<?php
/**
 * Who publishes the newspaper.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Brand;

use Pressylo\Extension\SettingsSection;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Settings\SettingsRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Imprint, contact and profiles, once for the footer, search engines and
 * emails.
 */
final class Publication {

	public const SECTION = 'publication';

	/**
	 * Profiles of the publication, in the order readers see them.
	 */
	public const NETWORKS = array(
		'facebook'  => 'Facebook',
		'x'         => 'X',
		'instagram' => 'Instagram',
		'youtube'   => 'YouTube',
		'tiktok'    => 'TikTok',
		'linkedin'  => 'LinkedIn',
		'threads'   => 'Threads',
		'bluesky'   => 'Bluesky',
		'mastodon'  => 'Mastodon',
		'whatsapp'  => 'WhatsApp',
		'telegram'  => 'Telegram',
	);

	private const PAGES = array( 'about', 'team', 'contact', 'rules', 'corrections', 'advertise' );

	/**
	 * What is needed.
	 *
	 * @param SettingsRepository $settings Where it is kept.
	 * @param Brand              $brand    The name.
	 */
	public function __construct(
		private readonly SettingsRepository $settings,
		private readonly Brand $brand,
	) {
	}

	/**
	 * Where the contact form sends a message.
	 *
	 * @param string $subject "question", "mistake", "advertising" or "privacy".
	 */
	public function get_contact_address( string $subject ): string {
		$values = $this->settings->get( self::SECTION );
		foreach ( array( $values[ "{$subject}_email" ] ?? '', $values['email'] ?? '', get_option( 'admin_email' ) ) as $address ) {
			if ( is_string( $address ) && is_email( $address ) ) {
				return $address;
			}
		}
		return '';
	}

	/**
	 * The settings.
	 */
	public static function get_settings_section(): SettingsSection {
		$text   = static fn( int $most ): array => array(
			'type'      => 'string',
			'maxLength' => $most,
			'default'   => '',
		);
		$fields = array(
			'publisher'           => $text( 200 ),
			'editor_name'         => $text( 200 ),
			'postal_address'      => $text( 500 ),
			'registration_number' => $text( 100 ),
			'phone'               => $text( 50 ),
			'email'               => $text( 190 ),
			'mistake_email'       => $text( 190 ),
			'advertising_email'   => $text( 190 ),
			'privacy_email'       => $text( 190 ),
			'second_calendar'     => array(
				'type'    => 'string',
				'enum'    => array( 'none', 'bangla', 'hijri' ),
				'default' => 'none',
			),
			'hijri_shift'         => array(
				'type'    => 'integer',
				'minimum' => -2,
				'maximum' => 2,
				'default' => 0,
			),
		);
		foreach ( self::PAGES as $page ) {
			$fields[ "{$page}_page_id" ] = array(
				'type'    => 'integer',
				'minimum' => 0,
				'default' => 0,
			);
		}
		foreach ( array_keys( self::NETWORKS ) as $network ) {
			$fields[ "{$network}_url" ] = $text( 500 );
		}
		return new SettingsSection( self::SECTION, __( 'Publication', 'pressylo' ), 'newsroom', 'manage_settings', InputFields::describe( $fields, array() ), self::check( ... ) );
	}

	/**
	 * For the theme.
	 *
	 * @return array<string, mixed>
	 */
	public function get(): array {
		$values   = $this->settings->get( self::SECTION );
		$profiles = array();
		foreach ( self::NETWORKS as $network => $label ) {
			if ( '' !== $values[ "{$network}_url" ] ) {
				$profiles[] = array(
					'network' => $network,
					'label'   => $label,
					'url'     => $values[ "{$network}_url" ],
				);
			}
		}
		$pages = array();
		foreach ( self::PAGES as $page ) {
			$id = (int) $values[ "{$page}_page_id" ];
			if ( $id && 'publish' === get_post_status( $id ) ) {
				$pages[ $page ] = array(
					'label' => get_the_title( $id ),
					'url'   => (string) get_permalink( $id ),
				);
			}
		}
		$privacy_id = (int) get_option( 'wp_page_for_privacy_policy' );
		if ( $privacy_id && 'publish' === get_post_status( $privacy_id ) ) {
			$pages['privacy'] = array(
				'label' => get_the_title( $privacy_id ),
				'url'   => (string) get_permalink( $privacy_id ),
			);
		}
		return array(
			'name'                => $this->brand->get_name(),
			'tagline'             => wp_specialchars_decode( (string) get_option( 'blogdescription' ), ENT_QUOTES ),
			'publisher'           => $values['publisher'],
			'editor'              => $values['editor_name'],
			'address'             => $values['postal_address'],
			'registration_number' => $values['registration_number'],
			'phone'               => $values['phone'],
			'email'               => $values['email'],
			'profiles'            => $profiles,
			'pages'               => $pages,
		);
	}

	/**
	 * Refuses addresses that lead nowhere.
	 *
	 * @param array<string, mixed> $values New values.
	 * @throws ActionException When one is wrong.
	 */
	private static function check( array $values ): void {
		$problems = array();
		foreach ( $values as $key => $value ) {
			if ( str_ends_with( $key, '_url' ) && '' !== $value && ! wp_http_validate_url( (string) $value ) ) {
				$problems[ $key ] = __( 'Please check this address. It begins with https://', 'pressylo' );
			}
			if ( str_ends_with( $key, 'email' ) && '' !== $value && ! is_email( (string) $value ) ) {
				$problems[ $key ] = __( 'Please check this email address.', 'pressylo' );
			}
			if ( str_ends_with( $key, '_page_id' ) && $value && 'page' !== get_post_type( (int) $value ) ) {
				$problems[ $key ] = __( 'This page does not exist any more.', 'pressylo' );
			}
		}
		if ( $problems ) {
			throw ActionException::invalid_input( $problems ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Encoded by REST.
		}
	}
}
