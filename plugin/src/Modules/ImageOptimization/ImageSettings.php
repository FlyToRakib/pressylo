<?php
/**
 * How images are optimized.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\ImageOptimization;

use Pressylo\Extension\SettingsSection;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Settings\SettingsRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings of the module. The defaults fit most newspapers.
 */
final class ImageSettings {

	public const SECTION = 'image_optimization';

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
		return new SettingsSection( self::SECTION, __( 'Image optimization', 'pressylo' ), ImageOptimizationModule::KEY, 'manage_settings', InputFields::describe( self::get_fields(), array() ) );
	}

	/**
	 * Their fields.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		return array(
			// Files for the website are WebP.
			'is_on_upload'     => array( 'default' => true ) + InputFields::flag(),
			// The browser makes a large JPEG smaller before it sends it.
			'is_shrunk_before' => array( 'default' => true ) + InputFields::flag(),
			'quality'          => array( 'default' => ImageQuality::Balanced->value ) + InputFields::choice( array_column( ImageQuality::cases(), 'value' ) ),
		);
	}

	/**
	 * Whether new images get light files.
	 */
	public function is_on_upload(): bool {
		return true === $this->settings->get( self::SECTION )['is_on_upload'];
	}

	/**
	 * Whether the browser makes large photos smaller.
	 */
	public function is_shrunk_before(): bool {
		return true === $this->settings->get( self::SECTION )['is_shrunk_before'];
	}

	/**
	 * How good light files look.
	 */
	public function get_quality(): ImageQuality {
		return ImageQuality::tryFrom( (string) $this->settings->get( self::SECTION )['quality'] ) ?? ImageQuality::Balanced;
	}
}
