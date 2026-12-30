<?php
/**
 * Rules for push messages to readers.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\WebPush;

use Pressylo\Extension\SettingsSection;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Settings\SettingsRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Few and good ones, so that nobody switches them off.
 */
final class ReaderPushSettings {

	public const SECTION = 'web_push';

	/**
	 * What is needed.
	 *
	 * @param SettingsRepository $settings Saved values.
	 */
	public function __construct( private readonly SettingsRepository $settings ) {
	}

	/**
	 * Describes them.
	 */
	public static function describe_section(): SettingsSection {
		$hour = static fn( int $usual ): array => array(
			'type'    => 'integer',
			'minimum' => 0,
			'maximum' => 23,
			'default' => $usual,
		);
		return new SettingsSection(
			self::SECTION,
			__( 'Push messages', 'pressylo' ),
			'web_push',
			'manage_settings',
			InputFields::describe(
				array(
					'sends_articles' => array( 'default' => true ) + InputFields::flag(),
					'most_a_day'     => array(
						'type'    => 'integer',
						'minimum' => 1,
						'maximum' => 20,
						'default' => 5,
					),
					'quiet_from'     => $hour( 22 ),
					'quiet_to'       => $hour( 7 ),
				),
				array()
			)
		);
	}

	/**
	 * Whether each new article goes to its followers.
	 */
	public function sends_articles(): bool {
		return true === ( $this->settings->get( self::SECTION )['sends_articles'] ?? true );
	}

	/**
	 * At most so many a day for each device.
	 */
	public function get_most_a_day(): int {
		return max( 1, (int) ( $this->settings->get( self::SECTION )['most_a_day'] ?? 5 ) );
	}

	/**
	 * Whether readers sleep now.
	 */
	public function is_quiet(): bool {
		$values = $this->settings->get( self::SECTION );
		$from   = (int) ( $values['quiet_from'] ?? 22 );
		$to     = (int) ( $values['quiet_to'] ?? 7 );
		$hour   = (int) wp_date( 'G' );
		return $from <= $to ? $hour >= $from && $hour < $to : $hour >= $from || $hour < $to;
	}
}
