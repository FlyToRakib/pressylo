<?php
/**
 * The ads themselves.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fields only, never code. Every change has to be approved again.
 */
final class Creatives {

	/**
	 * Places that are too small for a picture with text.
	 */
	private const SMALL_SLOTS = array( 'header_top', 'below_header', 'sponsor_line', 'phone_sticky' );

	/**
	 * What is needed.
	 *
	 * @param CreativeRepository     $creatives   The ads.
	 * @param CampaignSlotRepository $places      Where they are shown.
	 * @param AdSlots                $slots       All places.
	 * @param Advertisers            $advertisers Who pays.
	 * @param AdSettings             $settings    What is refused.
	 * @param AdNetworks             $networks    Ad networks.
	 */
	public function __construct(
		private readonly CreativeRepository $creatives,
		private readonly CampaignSlotRepository $places,
		private readonly AdSlots $slots,
		private readonly Advertisers $advertisers,
		private readonly AdSettings $settings,
		private readonly AdNetworks $networks,
	) {
	}

	/**
	 * An ad.
	 *
	 * @param int         $id    Its id.
	 * @param AccessScope $scope What the person may see.
	 * @return array<string, mixed>
	 * @throws ActionException When it does not exist.
	 */
	public function find( int $id, AccessScope $scope ): array {
		return $this->creatives->find( $id, $scope ) ?? throw ActionException::not_found();
	}

	/**
	 * Fields that a person fills in.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_input_fields(): array {
		return array(
			'creative_type'  => InputFields::choice( array_column( CreativeType::cases(), 'value' ) ),
			'size'           => InputFields::text( 10 ),
			'media_id'       => InputFields::id( 0 ),
			'phone_size'     => InputFields::text( 10 ),
			'phone_media_id' => InputFields::id( 0 ),
			'headline'       => InputFields::text( 90 ),
			'body'           => InputFields::text( 200 ),
			'target_url'     => InputFields::text( 1000 ),
			'alt_text'       => InputFields::text( 300 ),
			'paid_by'        => InputFields::text( 190 ),
			'network_key'    => InputFields::text( 40 ),
			'network_unit'   => InputFields::text( 120 ),
			'weight'         => array(
				'type'    => 'integer',
				'minimum' => 1,
				'maximum' => 100,
				'default' => 10,
			),
		);
	}

	/**
	 * Checks what a person filled in.
	 *
	 * @param array<string, mixed> $input    All fields of get_input_fields().
	 * @param array<string, mixed> $campaign The campaign.
	 * @return array<string, mixed> Values for the table.
	 * @throws ActionException When something is wrong.
	 */
	public function read( array $input, array $campaign ): array {
		$values = array_intersect_key( $input, self::get_input_fields() );
		foreach ( array( 'headline', 'body', 'alt_text', 'paid_by', 'network_unit' ) as $field ) {
			$values[ $field ] = sanitize_text_field( $values[ $field ] );
		}
		$type  = CreativeType::from( $values['creative_type'] );
		$needs = array(
			'headline'   => in_array( $type, array( CreativeType::Text, CreativeType::Native ), true ),
			'media_id'   => in_array( $type, array( CreativeType::Image, CreativeType::Native, CreativeType::Video ), true ),
			'size'       => in_array( $type, array( CreativeType::Image, CreativeType::Network ), true ),
			'alt_text'   => CreativeType::Image === $type,
			'target_url' => CreativeType::Network !== $type,
		);
		foreach ( array_keys( array_filter( $needs ) ) as $field ) {
			if ( empty( $values[ $field ] ) ) {
				throw ActionException::invalid_input( array( $field => esc_html__( 'This is needed.', 'pressylo' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- A name from the code.
			}
		}
		$this->check_advertiser( $campaign, $values );
		$slots = array_values( array_intersect_key( $this->slots->get_all(), array_flip( $this->places->find_for_campaigns( array( $campaign['id'] ) )[ $campaign['id'] ] ) ) );
		if ( $needs['size'] ) {
			$this->check_size( $values['size'], $slots, 'size' );
			if ( '' !== $values['phone_size'] ) {
				$this->check_size( $values['phone_size'], $slots, 'phone_size' );
			}
		}
		if ( CreativeType::Native === $type && $slots && ! array_diff( array_column( $slots, 'key' ), self::SMALL_SLOTS ) ) {
			throw ActionException::invalid_input( array( 'creative_type' => esc_html__( 'The places of this campaign are too small for a picture with text.', 'pressylo' ) ) );
		}
		if ( CreativeType::Network === $type ) {
			$this->check_network( $values, $campaign, $slots );
			return $values;
		}
		$values['network_key']  = '';
		$values['network_unit'] = '';
		$values['target_url']   = self::check_address( $values['target_url'] );
		if ( CreativeType::Text === $type ) {
			$values['media_id'] = 0;
		} else {
			$this->check_file( $values['media_id'], $type, $needs['size'] ? $values['size'] : '', 'media_id' );
		}
		if ( CreativeType::Image === $type && $values['phone_media_id'] ) {
			$this->check_file( $values['phone_media_id'], $type, $values['phone_size'], 'phone_media_id' );
		} else {
			$values['phone_media_id'] = 0;
			$values['phone_size']     = '';
		}
		return $values;
	}

	/**
	 * What the publication refuses, and what the law asks for.
	 *
	 * @param array<string, mixed> $campaign The campaign.
	 * @param array<string, mixed> $values   The ad.
	 * @throws ActionException When it may not be shown.
	 */
	public function check_advertiser( array $campaign, array $values ): void {
		if ( ! $campaign['advertiser_id'] ) {
			return;
		}
		$category = $this->advertisers->find( $campaign['advertiser_id'], AccessScope::everything() )['category'];
		if ( in_array( $category, $this->settings->read()['refused_categories'], true ) ) {
			/* translators: %s: kind of advertiser, e.g. "Gambling". */
			throw new ActionException( 'advertiser_refused', esc_html( sprintf( __( 'This newspaper takes no ads of this kind: %s.', 'pressylo' ), AdvertiserCategory::from( $category )->get_label() ) ), 409 );
		}
		if ( AdvertiserCategory::Politics->value === $category && '' === $values['paid_by'] ) {
			throw ActionException::invalid_input( array( 'paid_by' => esc_html__( 'Political ads must say who paid for them.', 'pressylo' ) ) );
		}
	}

	/**
	 * A size must exist in one of the places.
	 *
	 * @param string                     $size  E.g. "300x250".
	 * @param list<array<string, mixed>> $slots Places of the campaign.
	 * @param string                     $field Name of the field.
	 * @throws ActionException When it fits nowhere.
	 */
	private function check_size( string $size, array $slots, string $field ): void {
		$possible = array_values( array_unique( array_merge( ...array_map( static fn( array $slot ): array => array_merge( ...array_values( $slot['sizes'] ) ), $slots ) ) ) );
		if ( ! in_array( $size, $possible, true ) ) {
			/* translators: %s: list of sizes. */
			$words = $possible ? sprintf( __( 'The places of this campaign take these sizes: %s.', 'pressylo' ), implode( ', ', $possible ) ) : __( 'Choose the places of the campaign first.', 'pressylo' );
			throw ActionException::invalid_input( array( $field => esc_html( $words ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- A name from the code.
		}
	}

	/**
	 * A picture has the exact size, or twice of it for sharp screens.
	 *
	 * @param int          $id    The file.
	 * @param CreativeType $type  Kind of ad.
	 * @param string       $size  Wanted size. Empty for any.
	 * @param string       $field Name of the field.
	 * @throws ActionException When it cannot be used.
	 */
	private function check_file( int $id, CreativeType $type, string $size, string $field ): void {
		$is_right = CreativeType::Video === $type ? 'video/mp4' === get_post_mime_type( $id ) : wp_attachment_is_image( $id );
		$problem  = $is_right ? '' : ( CreativeType::Video === $type ? __( 'Please choose an MP4 video.', 'pressylo' ) : __( 'Please choose a picture.', 'pressylo' ) );
		$path     = (string) get_attached_file( $id );
		$most     = $this->settings->read()['image_kilobytes'];
		$wanted   = AdSize::read( $size );
		$facts    = wp_get_attachment_metadata( $id );
		if ( '' === $problem && $wanted ) {
			$is_exact = is_array( $facts ) && in_array( array( $facts['width'] ?? 0, $facts['height'] ?? 0 ), array( array( $wanted->width, $wanted->height ), array( 2 * $wanted->width, 2 * $wanted->height ) ), true );
			/* translators: 1: size, 2: twice of it. */
			$problem = $is_exact ? '' : sprintf( __( 'This picture must be exactly %1$s, or %2$s for sharp screens.', 'pressylo' ), $size, ( 2 * $wanted->width ) . 'x' . ( 2 * $wanted->height ) );
		}
		if ( '' === $problem && $wanted && is_file( $path ) && filesize( $path ) > $most * KB_IN_BYTES ) {
			/* translators: %d: number of kilobytes. */
			$problem = sprintf( __( 'This picture is too heavy. At most %d KB, so pages stay fast.', 'pressylo' ), $most );
		}
		if ( '' !== $problem ) {
			throw ActionException::invalid_input( array( $field => esc_html( $problem ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- A name from the code.
		}
	}

	/**
	 * Only a normal address of a website.
	 *
	 * @param string $url Written by a person.
	 * @throws ActionException When it is something else.
	 */
	private static function check_address( string $url ): string {
		$clean = sanitize_url( trim( $url ), array( 'https', 'http' ) );
		if ( '' === $clean || ! wp_parse_url( $clean, PHP_URL_HOST ) ) {
			throw ActionException::invalid_input( array( 'target_url' => esc_html__( 'Please enter a complete address, e.g. https://example.com.', 'pressylo' ) ) );
		}
		return $clean;
	}

	/**
	 * Numbers of an ad network.
	 *
	 * @param array<string, mixed>       $values   The ad.
	 * @param array<string, mixed>       $campaign The campaign.
	 * @param list<array<string, mixed>> $slots    Its places.
	 * @throws ActionException When something does not fit.
	 */
	private function check_network( array $values, array $campaign, array $slots ): void {
		$network = $this->networks->find( $values['network_key'] );
		if ( ! $network ) {
			throw ActionException::invalid_input( array( 'network_key' => esc_html__( 'Please choose an ad network.', 'pressylo' ) ) );
		}
		if ( PriorityTier::Network->value !== $campaign['priority_tier'] ) {
			throw ActionException::invalid_input( array( 'creative_type' => esc_html__( 'Only a campaign of the kind "Ad network" can show this.', 'pressylo' ) ) );
		}
		if ( 1 !== preg_match( '/' . str_replace( '/', '\/', $network->unit_pattern ) . '/D', $values['network_unit'] ) ) {
			throw ActionException::invalid_input( array( 'network_unit' => esc_html( $network->unit_help ) ) );
		}
		$allowed = array_diff( array_column( $slots, 'key' ), $network->forbidden_slots );
		if ( ! $allowed ) {
			throw ActionException::invalid_input( array( 'network_key' => esc_html__( 'The rules of this network forbid the places of this campaign.', 'pressylo' ) ) );
		}
	}

	/**
	 * Schema of an ad.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		$text   = array( 'type' => 'string' );
		$number = array( 'type' => 'integer' );
		return array(
			'id'              => $number,
			'version'         => $number,
			'campaign_id'     => $number,
			'campaign_name'   => $text,
			'advertiser_name' => $text,
			'review_status'   => InputFields::choice( array_column( CreativeStatus::cases(), 'value' ) ),
			'review_note'     => $text,
			'link_problem'    => $text,
			'image_url'       => $text,
			'video_url'       => $text,
			'phone_image_url' => $text,
		) + array_map( static fn( array $field ): array => array_intersect_key( $field, array_flip( array( 'type', 'enum' ) ) ), self::get_input_fields() );
	}

	/**
	 * What people see of some ads.
	 *
	 * @param list<array<string, mixed>> $rows      The ads.
	 * @param array<int, string>         $campaigns Names of their campaigns by id.
	 * @return list<array<string, mixed>>
	 */
	public function describe_many( array $rows, array $campaigns ): array {
		$names = $this->advertisers->get_names( array_column( $rows, 'advertiser_id' ) );
		_prime_post_caches( array_values( array_filter( array( ...array_column( $rows, 'media_id' ), ...array_column( $rows, 'phone_media_id' ) ) ) ), false, true );
		return array_map(
			static fn( array $row ): array => array(
				'version'         => $row['lock_version'],
				'campaign_name'   => $campaigns[ $row['campaign_id'] ] ?? '',
				'advertiser_name' => $names[ $row['advertiser_id'] ] ?? '',
				'image_url'       => CreativeType::Video->value === $row['creative_type'] ? '' : (string) wp_get_attachment_image_url( $row['media_id'], 'full' ),
				'video_url'       => CreativeType::Video->value === $row['creative_type'] ? (string) wp_get_attachment_url( $row['media_id'] ) : '',
				'phone_image_url' => $row['phone_media_id'] ? (string) wp_get_attachment_image_url( $row['phone_media_id'], 'full' ) : '',
			) + array_intersect_key( $row, self::get_fields() ),
			$rows
		);
	}
}
