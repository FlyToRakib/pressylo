<?php
/**
 * What can be written about an article.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

use Pressylo\Modules\Authors\CreditRole;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The same fields for the Newsroom, the API and AI.
 */
final class ArticleFields {

	/**
	 * Fields that lie in our own row under the same name.
	 */
	public const DETAILS = array( 'story_format', 'desk_id', 'priority', 'due_at', 'embargo_until', 'expires_at', 'expiry_action', 'is_breaking', 'is_exclusive', 'is_sponsored', 'sponsor_id', 'ad_mode', 'has_paid_links', 'lead_media', 'format_fields', 'search_settings', 'related_ids', 'place_name', 'kicker', 'dateline', 'language', 'source_name', 'front_headline', 'social_headline', 'label', 'push_mode', 'push_text', 'ai_use' );

	/**
	 * Fields with a moment.
	 */
	public const MOMENTS = array( 'due_at', 'embargo_until', 'expires_at' );

	/**
	 * Fields for creating and changing. What is not sent stays as it is.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_input_fields(): array {
		$flag = array( 'type' => 'boolean' );
		$id   = array(
			'type'    => 'integer',
			'minimum' => 0,
		);
		$ids  = static fn( int $most ): array => array(
			'type'     => 'array',
			'items'    => InputFields::id(),
			'maxItems' => $most,
		);
		return array(
			'headline'        => self::text( 300 ),
			'content'         => self::text( 800000 ),
			'standfirst'      => self::text( 1000 ),
			'slug'            => self::text( 200 ),
			'main_image_id'   => $id,
			'main_section_id' => $id,
			'section_ids'     => $ids( 20 ),
			'topic_ids'       => $ids( 50 ),
			'bylines'         => array(
				'type'     => 'array',
				'items'    => InputFields::describe(
					array(
						'author_profile_id' => InputFields::id(),
						'credit_role'       => InputFields::choice( array_column( CreditRole::cases(), 'value' ) ),
					)
				),
				'maxItems' => 20,
			),
			'has_comments'    => $flag,
			'story_format'    => InputFields::choice( StoryFormat::list_keys() ),
			'desk_id'         => $id,
			'priority'        => array(
				'type'    => 'integer',
				'minimum' => 0,
				'maximum' => 3,
			),
			'due_at'          => self::moment(),
			'embargo_until'   => self::moment(),
			'expires_at'      => self::moment(),
			'expiry_action'   => InputFields::choice( array_column( ExpiryAction::cases(), 'value' ) ),
			'is_breaking'     => $flag,
			'is_exclusive'    => $flag,
			'is_sponsored'    => $flag,
			'sponsor_id'      => $id,
			'ad_mode'         => InputFields::choice( array_column( AdMode::cases(), 'value' ) ),
			'has_paid_links'  => $flag,
			'lead_media'      => InputFields::describe(
				array(
					'kind'           => InputFields::choice( array( 'video', 'audio', 'gallery' ) ),
					'url'            => self::text( 2000 ),
					'attachment_id'  => $id,
					'attachment_ids' => $ids( 200 ),
					// Only for an address. A file has its own in the media library.
					'caption'        => self::text( 500 ),
					'credit'         => self::text( 200 ),
				),
				array()
			),
			'format_fields'   => InputFields::describe(
				array(
					'rating'        => array(
						'type'    => 'number',
						'minimum' => 0,
						'maximum' => 5,
					),
					'reviewed_item' => self::text( 200 ),
					'claim'         => self::text( 500 ),
					'claimed_by'    => self::text( 200 ),
					'verdict'       => InputFields::choice( array_column( Verdict::cases(), 'value' ) ),
					'person_name'   => self::text( 200 ),
					'person_role'   => self::text( 200 ),
				),
				array()
			),
			'search_settings' => InputFields::describe(
				array(
					'title'        => self::text( 200 ),
					'description'  => self::text( 500 ),
					'is_hidden'    => $flag,
					'original_url' => self::text( 2000 ),
					// How much of the text search engines may show. Empty is as much as they like.
					'excerpt_rule' => InputFields::choice( array( '', 'short', 'none' ) ),
				),
				array()
			),
			'related_ids'     => $ids( 10 ),
			'place_name'      => self::text( 190 ),
			'kicker'          => self::text( 190 ),
			'dateline'        => self::text( 190 ),
			'language'        => ArticleLanguage::get_schema(),
			'source_name'     => self::text( 190 ),
			'front_headline'  => self::text( 300 ),
			'social_headline' => self::text( 300 ),
			'label'           => self::text( 20 ),
			'push_mode'       => InputFields::choice( array( 'auto', 'off' ) ),
			'push_text'       => self::text( 150 ),
			'ai_use'          => InputFields::choice( array( 'none', 'assisted', 'written' ) ),
		);
	}

	/**
	 * The article and the version that the person has seen.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_reference_fields(): array {
		return array(
			'article_id' => InputFields::id(),
			'version'    => InputFields::id(),
		);
	}

	/**
	 * Text that may be empty, but only counts when it is sent.
	 *
	 * @param int $most Most letters.
	 * @return array<string, mixed>
	 */
	private static function text( int $most ): array {
		return array(
			'type'      => 'string',
			'maxLength' => $most,
		);
	}

	/**
	 * A moment in UTC, or null for none.
	 *
	 * @return array<string, mixed>
	 */
	public static function moment(): array {
		return array(
			'type'   => array( 'string', 'null' ),
			'format' => 'date-time',
		);
	}
}
