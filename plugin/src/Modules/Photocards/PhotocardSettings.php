<?php
/**
 * What is drawn by itself.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Photocards;

use Pressylo\Extension\SettingsSection;
use Pressylo\Modules\Articles\StoryFormat;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Settings\SettingsRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings of photocards.
 */
final class PhotocardSettings {

	public const SECTION = 'photocards';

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
		return new SettingsSection( self::SECTION, __( 'Photocards', 'pressylo' ), 'photocards', 'manage_photocard_templates', InputFields::describe( self::get_fields(), array() ) );
	}

	/**
	 * Their fields.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		return array(
			'is_automatic'   => array( 'default' => true ) + InputFields::flag(),
			'sizes'          => array(
				'type'        => 'array',
				'items'       => InputFields::choice( array_column( CardSize::cases(), 'value' ) ),
				'uniqueItems' => true,
				'default'     => array( CardSize::Square->value ),
			),
			// Empty means all of them.
			'section_ids'    => InputFields::ids( 200 ),
			// Empty means all of them.
			'story_formats'  => array(
				'type'        => 'array',
				'items'       => InputFields::choice( StoryFormat::list_keys() ),
				'uniqueItems' => true,
				'default'     => array(),
			),
			// Already when an article is approved or planned. Until it is public, the card says so.
			'is_early'       => InputFields::flag(),
			// The card instead of the clean photo when somebody shares the article.
			'is_share_image' => InputFields::flag(),
		);
	}

	/**
	 * All of them.
	 *
	 * @return array<string, mixed>
	 */
	public function read(): array {
		return $this->settings->get( self::SECTION );
	}
}
