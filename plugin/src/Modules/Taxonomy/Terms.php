<?php
/**
 * Sections and topics.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Taxonomy;

use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\RecordChange;
use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * They are the categories and tags of WordPress, so every theme and plugin
 * knows them.
 */
final class Terms {

	public const SECTION = 'category';

	public const TOPIC = 'post_tag';

	/**
	 * On a term that is being removed: where its articles go. 0 for nowhere.
	 */
	public const MOVES_TO = 'pressylo_moves_to';

	/**
	 * Schema of describe().
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		$text   = array( 'type' => 'string' );
		$number = array( 'type' => 'integer' );
		$flag   = array( 'type' => 'boolean' );
		return array(
			'id'               => $number,
			'name'             => $text,
			'slug'             => $text,
			'description'      => $text,
			'parent_id'        => $number,
			'article_count'    => $number,
			'url'              => $text,
			'is_default'       => $flag,
			'is_being_removed' => $flag,
		);
	}

	/**
	 * Fields that can be sent for a section or topic.
	 *
	 * @param bool $has_parent Whether it can lie below another one.
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_input_fields( bool $has_parent ): array {
		return array(
			'name'        => InputFields::text( 200, 1 ),
			'slug'        => array(
				'type'      => 'string',
				'maxLength' => 200,
			),
			'description' => array(
				'type'      => 'string',
				'maxLength' => 5000,
			),
		) + ( $has_parent ? array(
			'parent_id' => array(
				'type'    => 'integer',
				'minimum' => 0,
			),
		) : array() );
	}

	/**
	 * What the app gets.
	 *
	 * @param WP_Term $term A section or topic.
	 * @return array<string, mixed>
	 */
	public static function describe( WP_Term $term ): array {
		$url = get_term_link( $term );
		return array(
			'id'               => $term->term_id,
			'name'             => self::get_name( $term ),
			'slug'             => urldecode( $term->slug ),
			'description'      => $term->description,
			'parent_id'        => $term->parent,
			'article_count'    => $term->count,
			'url'              => is_string( $url ) ? $url : '',
			'is_default'       => self::SECTION === $term->taxonomy && (int) get_option( 'default_category' ) === $term->term_id,
			'is_being_removed' => metadata_exists( 'term', $term->term_id, self::MOVES_TO ),
		);
	}

	/**
	 * Its name as people wrote it. WordPress saves "&" as "&amp;".
	 *
	 * @param WP_Term $term A section or topic.
	 */
	public static function get_name( WP_Term $term ): string {
		return htmlspecialchars_decode( $term->name, ENT_QUOTES );
	}

	/**
	 * A section or topic that can be changed.
	 *
	 * @param string $taxonomy Terms::SECTION or Terms::TOPIC.
	 * @param int    $id       Its id.
	 * @throws ActionException When there is none, or it is being removed.
	 */
	public static function find( string $taxonomy, int $id ): WP_Term {
		$term = get_term( $id, $taxonomy );
		if ( ! $term instanceof WP_Term ) {
			throw ActionException::not_found();
		}
		if ( metadata_exists( 'term', $id, self::MOVES_TO ) ) {
			throw new ActionException( 'is_being_removed', esc_html__( 'This is being removed at the moment.', 'pressylo' ), 409 );
		}
		return $term;
	}

	/**
	 * Where the articles of a term go that is being deleted. A section always
	 * has one, also when it is deleted in wp-admin.
	 *
	 * @param int    $id       The term.
	 * @param string $taxonomy Kind.
	 * @return int 0 for none.
	 */
	public static function find_replacement( int $id, string $taxonomy ): int {
		$chosen = (int) get_term_meta( $id, self::MOVES_TO, true );
		$target = $chosen && term_exists( $chosen, $taxonomy ) ? $chosen : 0;
		$target = $target || self::SECTION !== $taxonomy ? $target : (int) get_option( 'default_category' );
		return $target === $id ? 0 : $target;
	}

	/**
	 * Makes or changes a section or topic.
	 *
	 * @param string               $taxonomy Terms::SECTION or Terms::TOPIC.
	 * @param array<string, mixed> $input    Fields that were sent. A new one needs "name".
	 * @param WP_Term|null         $before   Null for a new one.
	 * @return array{0: WP_Term, 1: RecordChange}
	 * @throws ActionException When WordPress refuses it.
	 */
	public static function save( string $taxonomy, array $input, ?WP_Term $before = null ): array {
		$fields = array();
		foreach ( array(
			'name'        => 'name',
			'slug'        => 'slug',
			'description' => 'description',
			'parent_id'   => 'parent',
		) as $field => $column ) {
			if ( isset( $input[ $field ] ) ) {
				$fields[ $column ] = is_string( $input[ $field ] ) ? wp_slash( $input[ $field ] ) : $input[ $field ];
			}
		}
		if ( isset( $fields['name'] ) && '' === trim( sanitize_text_field( $input['name'] ) ) ) {
			throw ActionException::invalid_input( array( 'name' => esc_html__( 'Please enter a name.', 'pressylo' ) ) );
		}
		if ( ! empty( $fields['parent'] ) ) {
			self::check_parent( $taxonomy, $fields['parent'], $before );
		}
		$result = $before ? wp_update_term( $before->term_id, $taxonomy, $fields ) : wp_insert_term( $fields['name'] ?? '', $taxonomy, $fields );
		if ( is_wp_error( $result ) ) {
			$message = esc_html( wp_strip_all_tags( $result->get_error_message() ) );
			throw ActionException::invalid_input( 'duplicate_term_slug' === $result->get_error_code() ? array( 'slug' => $message ) : array( 'name' => $message ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Escaped above.
		}
		$term = self::find( $taxonomy, (int) $result['term_id'] );
		return array( $term, RecordChange::create( $taxonomy, $term->term_id, self::get_name( $term ), $before ? self::describe_for_log( $before ) : array(), self::describe_for_log( $term ) ) );
	}

	/**
	 * What the audit log keeps.
	 *
	 * @param WP_Term $term A section or topic.
	 * @return array<string, mixed>
	 */
	public static function describe_for_log( WP_Term $term ): array {
		return array(
			'name'        => self::get_name( $term ),
			'slug'        => urldecode( $term->slug ),
			'description' => $term->description,
			'parent_id'   => $term->parent,
		);
	}

	/**
	 * The one above must exist and must not lie below this one.
	 *
	 * @param string       $taxonomy  Kind.
	 * @param int          $parent_id The one above.
	 * @param WP_Term|null $term      This one, when it exists.
	 * @throws ActionException When it cannot be chosen.
	 */
	private static function check_parent( string $taxonomy, int $parent_id, ?WP_Term $term ): void {
		$parent = get_term( $parent_id, $taxonomy );
		if ( ! $parent instanceof WP_Term || metadata_exists( 'term', $parent_id, self::MOVES_TO ) || ( $term && ( $parent_id === $term->term_id || in_array( $term->term_id, get_ancestors( $parent_id, $taxonomy, 'taxonomy' ), true ) ) ) ) {
			throw ActionException::invalid_input( array( 'parent_id' => esc_html__( 'This section cannot be chosen here.', 'pressylo' ) ) );
		}
	}
}
