<?php
/**
 * Finds the workflow of an article.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Workflow;

use Pressylo\Modules\Articles\ArticleStage;
use Pressylo\Modules\Taxonomy\Terms;
use Pressylo\Platform\Settings\SettingsRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The section decides. Without a choice there, the usual one counts.
 */
final class Workflows {

	public const FREE = 'free';

	public const KEYS = array( self::FREE, 'simple', 'standard', 'strict' );

	/**
	 * Choice of a section, on its term.
	 */
	public const CHOICE = 'pressylo_workflow';

	/**
	 * What is needed.
	 *
	 * @param SettingsRepository $settings All settings.
	 */
	public function __construct( private readonly SettingsRepository $settings ) {
	}

	/**
	 * All four.
	 *
	 * @return list<Workflow>
	 */
	public function get_all(): array {
		return array_map( $this->find( ... ), self::KEYS );
	}

	/**
	 * The one that counts when a section has not chosen.
	 */
	public function get_start_key(): string {
		return $this->settings->get( WorkflowSettings::SECTION )['start_workflow'];
	}

	/**
	 * One of them.
	 *
	 * @param string $key Its key.
	 */
	public function find( string $key ): Workflow {
		if ( self::FREE === $key || ! in_array( $key, self::KEYS, true ) ) {
			return new Workflow( self::FREE, array( new WorkflowStage( ArticleStage::Ready ) ) );
		}
		$stages = array_map(
			static fn( array $stage ): WorkflowStage => new WorkflowStage( ArticleStage::from( $stage['key'] ), $stage['checklist'], $stage['time_limit_hours'], $stage['needs_other_person'] ),
			$this->settings->get( WorkflowSettings::SECTION )[ $key ]
		);
		return new Workflow( $key, array_values( $stages ) );
	}

	/**
	 * The one of a section. A section below another one follows it.
	 *
	 * @param int $section_id The section. 0 for none.
	 */
	public function find_for_section( int $section_id ): Workflow {
		$ids = $section_id ? array( $section_id, ...get_ancestors( $section_id, Terms::SECTION, 'taxonomy' ) ) : array();
		foreach ( $ids as $id ) {
			$key = get_term_meta( $id, self::CHOICE, true );
			if ( is_string( $key ) && in_array( $key, self::KEYS, true ) ) {
				return $this->find( $key );
			}
		}
		return $this->find( $this->get_start_key() );
	}

	/**
	 * Reads the choices of many sections in one query.
	 *
	 * @param list<int> $section_ids Sections.
	 */
	public function prime( array $section_ids ): void {
		$ids = array_values( array_unique( array_filter( $section_ids ) ) );
		_prime_term_caches( $ids, false );
		foreach ( $ids as $id ) {
			$ids = array( ...$ids, ...get_ancestors( $id, Terms::SECTION, 'taxonomy' ) );
		}
		update_termmeta_cache( array_values( array_unique( $ids ) ) );
	}

	/**
	 * Sections that have chosen, by workflow.
	 *
	 * @return array<string, list<int>>
	 */
	public function get_section_choices(): array {
		$ids     = get_terms(
			array(
				'taxonomy'   => Terms::SECTION,
				'hide_empty' => false,
				'fields'     => 'ids',
				'meta_key'   => self::CHOICE, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- A newspaper has some dozen sections.
			)
		);
		$choices = array_fill_keys( self::KEYS, array() );
		foreach ( is_array( $ids ) ? $ids : array() as $id ) {
			$key = get_term_meta( (int) $id, self::CHOICE, true );
			if ( isset( $choices[ $key ] ) ) {
				$choices[ $key ][] = (int) $id;
			}
		}
		return $choices;
	}
}
