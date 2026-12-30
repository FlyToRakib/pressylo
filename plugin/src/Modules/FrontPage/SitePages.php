<?php
/**
 * Pages such as "About us", for the Newsroom.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\FrontPage;

use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Data\EditConflictException;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * They are normal pages of WordPress. Only what the actions share is here.
 */
final class SitePages {

	/**
	 * States that the list knows, by the state of WordPress.
	 */
	public const STATES = array( 'publish', 'draft', 'private', 'future', 'pending' );

	/**
	 * Finds a page.
	 *
	 * @param int $id The page.
	 * @throws ActionException When it does not exist.
	 */
	public static function find( int $id ): WP_Post {
		$post = get_post( $id );
		return $post instanceof WP_Post && 'page' === $post->post_type && in_array( $post->post_status, self::STATES, true ) ? $post : throw ActionException::not_found();
	}

	/**
	 * Finds a page and makes sure that nobody else has changed it.
	 *
	 * @param int $id      The page.
	 * @param int $version Version that the person has seen.
	 * @throws EditConflictException When somebody was faster.
	 */
	public static function find_version( int $id, int $version ): WP_Post {
		$post = self::find( $id );
		if ( self::get_version( $post ) !== $version ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Values of the record, encoded by REST.
			throw new EditConflictException( self::describe( $post ) );
		}
		return $post;
	}

	/**
	 * Changes with every new content.
	 *
	 * @param WP_Post $post The page.
	 */
	private static function get_version( WP_Post $post ): int {
		return crc32( implode( '|', array( $post->post_title, $post->post_name, $post->post_content, $post->post_status, $post->post_parent ) ) );
	}

	/**
	 * Saves values of a page.
	 *
	 * @param array<string, mixed> $values Fields of WordPress.
	 * @return WP_Post The page as it is now.
	 * @throws ActionException When WordPress refuses it.
	 */
	public static function save( array $values ): WP_Post {
		// A page may begin without a word.
		add_filter( 'wp_insert_post_empty_content', '__return_false', PHP_INT_MAX );
		$values = wp_slash( array( 'post_type' => 'page' ) + $values );
		$id     = isset( $values['ID'] ) ? wp_update_post( $values, true ) : wp_insert_post( $values, true );
		remove_filter( 'wp_insert_post_empty_content', '__return_false', PHP_INT_MAX );
		if ( is_wp_error( $id ) ) {
			throw new ActionException( 'not_saved', esc_html( $id->get_error_message() ), 409 );
		}
		return self::find( $id );
	}

	/**
	 * Input as WordPress names it.
	 *
	 * @param array<string, mixed> $input Checked input.
	 * @param int                  $id    The page. 0 for a new one.
	 * @return array<string, mixed>
	 * @throws ActionException When the page above it does not fit.
	 */
	public static function read( array $input, int $id = 0 ): array {
		$values = array();
		if ( isset( $input['title'] ) ) {
			$values['post_title'] = sanitize_text_field( $input['title'] );
		}
		if ( isset( $input['slug'] ) ) {
			$values['post_name'] = sanitize_title( $input['slug'] );
		}
		if ( isset( $input['content'] ) ) {
			$values['post_content'] = $input['content'];
		}
		if ( isset( $input['parent_id'] ) ) {
			$above = $input['parent_id'];
			if ( $above && ( $above === $id || 'page' !== get_post_type( $above ) || in_array( $id, get_post_ancestors( $above ), true ) ) ) {
				throw ActionException::invalid_input( array( 'parent_id' => esc_html__( 'This page cannot stand above it.', 'pressylo' ) ) );
			}
			$values['post_parent'] = $above;
		}
		return $values;
	}

	/**
	 * What can be written.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_input_fields(): array {
		return array(
			'title'     => InputFields::text( 300 ),
			'slug'      => InputFields::text( 190 ),
			'content'   => InputFields::text( 800000 ),
			'parent_id' => array(
				'type'    => 'integer',
				'minimum' => 0,
			),
		);
	}

	/**
	 * Schema of a page.
	 *
	 * @param bool $has_text Whether its text belongs to it.
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields( bool $has_text = true ): array {
		$text   = array( 'type' => 'string' );
		$number = array( 'type' => 'integer' );
		return array(
			'id'          => $number,
			'version'     => $number,
			'title'       => $text,
			'slug'        => $text,
			'status'      => $text,
			'parent_id'   => $number,
			'url'         => $text,
			'preview_url' => $text,
			'updated_at'  => $text,
			'role'        => InputFields::choice( array( '', 'front', 'privacy', 'posts' ) ),
		) + ( $has_text ? array( 'content' => $text ) : array() );
	}

	/**
	 * A page for the Newsroom.
	 *
	 * @param WP_Post $post     The page.
	 * @param bool    $has_text Whether its text belongs to it.
	 * @return array<string, mixed>
	 */
	public static function describe( WP_Post $post, bool $has_text = true ): array {
		return array(
			'id'          => $post->ID,
			'version'     => self::get_version( $post ),
			'title'       => $post->post_title,
			'slug'        => $post->post_name,
			'status'      => $post->post_status,
			'parent_id'   => $post->post_parent,
			'url'         => (string) get_permalink( $post ),
			'preview_url' => (string) get_preview_post_link( $post ),
			// A draft that nobody has changed yet has no time in UTC.
			'updated_at'  => get_gmt_from_date( $post->post_modified ),
			'role'        => match ( $post->ID ) {
				0 => '',
				'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : -1 => 'front',
				(int) get_option( 'page_for_posts' ) => 'posts',
				(int) get_option( 'wp_page_for_privacy_policy' ) => 'privacy',
				default => '',
			},
		) + ( $has_text ? array( 'content' => $post->post_content ) : array() );
	}
}
