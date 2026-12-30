<?php
/**
 * Settings of reader accounts.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Readers;

use Pressylo\Extension\SettingsSection;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Settings\SettingsRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What happens to comments when somebody leaves.
 */
final class ReaderSettings {

	public const SECTION = 'readers';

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
		return new SettingsSection(
			self::SECTION,
			__( 'Reader accounts', 'pressylo' ),
			'readers',
			'manage_settings',
			InputFields::describe( array( 'deletes_comments' => InputFields::flag() ), array() )
		);
	}

	/**
	 * Whether comments go with the account. Otherwise they stay without a name.
	 */
	public function deletes_comments(): bool {
		return true === ( $this->settings->get( self::SECTION )['deletes_comments'] ?? false );
	}
}
