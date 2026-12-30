<?php
/**
 * Settings of the API.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Api;

use Pressylo\Extension\SettingsSection;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Settings\SettingsRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether everybody may read public articles as data.
 */
final class ApiSettings {

	public const SECTION = 'api';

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
			__( 'API', 'pressylo' ),
			'api',
			'manage_api',
			InputFields::describe( array( 'has_public_api' => array( 'default' => true ) + InputFields::flag() ), array() )
		);
	}

	/**
	 * Whether the addresses without a key answer.
	 */
	public function has_public_api(): bool {
		return true === ( $this->settings->get( self::SECTION )['has_public_api'] ?? true );
	}
}
