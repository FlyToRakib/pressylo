<?php
/**
 * What the newspaper writes.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

use Pressylo\Extension\SettingsSection;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Kinds of articles that people can choose.
 */
final class EditorialSettings {

	public const SECTION = 'editorial';

	/**
	 * Describes them.
	 */
	public static function describe_section(): SettingsSection {
		return new SettingsSection(
			self::SECTION,
			__( 'Kinds of articles', 'pressylo' ),
			'articles',
			'manage_settings',
			InputFields::describe(
				array(
					// Empty: all. Articles keep the kind they have.
					'used_formats' => array(
						'type'        => 'array',
						'items'       => InputFields::choice( StoryFormat::list_keys() ),
						'uniqueItems' => true,
						'default'     => array(),
					),
				),
				array()
			)
		);
	}
}
