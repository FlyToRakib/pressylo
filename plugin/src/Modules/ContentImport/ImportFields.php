<?php
/**
 * What another program can send.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\ContentImport;

use Pressylo\Modules\Articles\ArticleLanguage;
use Pressylo\Modules\Articles\StoryFormat;
use Pressylo\Modules\MediaLibrary\MediaLicence;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The same fields for an app, a feed, an outside API and a table.
 */
final class ImportFields {

	/**
	 * Fields that can be found in the data of an outside API.
	 */
	public const MAPPED = array( 'external_id', 'headline', 'body', 'standfirst', 'section', 'topics', 'original_url', 'published_at', 'image_url', 'image_credit' );

	/**
	 * All fields.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get(): array {
		$moment = array(
			'type'   => 'string',
			'format' => 'date-time',
		);
		return array(
			'external_id'   => InputFields::text( 500, 1 ),
			'headline'      => InputFields::text( 300 ),
			'body'          => InputFields::text( 500000 ),
			// Facts instead of a text. AI writes the article from them.
			'material'      => InputFields::text( 100000 ),
			'instruction'   => InputFields::text( 2000 ),
			'language'      => ArticleLanguage::get_schema(),
			'standfirst'    => InputFields::text( 1000 ),
			// Name, address word or number.
			'section'       => array( 'type' => array( 'string', 'integer' ) ),
			'topics'        => array(
				'type'     => 'array',
				'maxItems' => 20,
				'items'    => InputFields::text( 100, 1 ),
			),
			'story_format'  => InputFields::choice( StoryFormat::list_keys() ),
			'author_name'   => InputFields::text( 190 ),
			'original_url'  => InputFields::text( 1000 ),
			// In the past: when it was published before. In the future: when it shall be.
			'published_at'  => $moment,
			'image_url'     => InputFields::text( 1000 ),
			'image_credit'  => InputFields::text( 200 ),
			'image_licence' => InputFields::choice( array_column( MediaLicence::cases(), 'value' ) ),
			'source_urls'   => array(
				'type'     => 'array',
				'maxItems' => 20,
				'items'    => InputFields::text( 1000, 1 ),
			),
			'is_ai_written' => InputFields::flag(),
		);
	}
}
