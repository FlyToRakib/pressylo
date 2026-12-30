<?php
/**
 * Who may comment, and what waits.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Comments;

use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * These are the settings of WordPress. Nothing is saved twice.
 */
final class CommentRules {

	/**
	 * Our names, and the options of WordPress.
	 */
	private const OPTIONS = array(
		'is_open_at_first'  => 'default_comment_status',
		'needs_account'     => 'comment_registration',
		'all_wait'          => 'comment_moderation',
		'first_one_waits'   => 'comment_previously_approved',
		'most_links'        => 'comment_max_links',
		'closes_after_days' => 'close_comments_days_old',
		'waiting_words'     => 'moderation_keys',
		'blocked_words'     => 'disallowed_keys',
	);

	/**
	 * Schema of the rules.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		$flag = array( 'type' => 'boolean' );
		return array(
			'is_open_at_first'  => $flag,
			'needs_account'     => $flag,
			'all_wait'          => $flag,
			'first_one_waits'   => $flag,
			'most_links'        => array(
				'type'    => 'integer',
				'minimum' => 0,
				'maximum' => 50,
			),
			'closes_after_days' => array(
				'type'    => 'integer',
				'minimum' => 0,
				'maximum' => 3650,
			),
			'waiting_words'     => InputFields::text( 20000 ),
			'blocked_words'     => InputFields::text( 20000 ),
		);
	}

	/**
	 * The rules as they are now.
	 *
	 * @return array<string, bool|int|string>
	 */
	public static function read(): array {
		return array(
			'is_open_at_first'  => 'open' === get_option( 'default_comment_status' ),
			'needs_account'     => (bool) get_option( 'comment_registration' ),
			'all_wait'          => (bool) get_option( 'comment_moderation' ),
			'first_one_waits'   => (bool) get_option( 'comment_previously_approved' ),
			'most_links'        => (int) get_option( 'comment_max_links' ),
			'closes_after_days' => get_option( 'close_comments_for_old_posts' ) ? (int) get_option( 'close_comments_days_old' ) : 0,
			'waiting_words'     => (string) get_option( 'moderation_keys' ),
			'blocked_words'     => (string) get_option( 'disallowed_keys' ),
		);
	}

	/**
	 * Saves them.
	 *
	 * @param array<string, bool|int|string> $rules New rules.
	 */
	public static function save( array $rules ): void {
		foreach ( self::OPTIONS as $name => $option ) {
			$value = $rules[ $name ];
			if ( 'closes_after_days' === $name && 0 === $value ) {
				continue;
			}
			update_option(
				$option,
				match ( $name ) {
					'is_open_at_first'                => $value ? 'open' : 'closed',
					'waiting_words', 'blocked_words'  => sanitize_textarea_field( (string) $value ),
					default                           => (int) $value,
				}
			);
		}
		update_option( 'close_comments_for_old_posts', $rules['closes_after_days'] > 0 ? 1 : 0 );
	}
}
