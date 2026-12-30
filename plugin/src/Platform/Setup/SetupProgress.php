<?php
/**
 * Remembers how far the setup is.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Setup;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each step is stored when it is done, so closing the browser loses nothing.
 */
final class SetupProgress {

	private const OPTION = 'pressylo_setup';

	/**
	 * What is stored.
	 *
	 * @return array{steps: array<string, string>, kind: string, country: string, is_finished: bool, are_next_steps_closed: bool, page_ids: array<string, int>}
	 */
	public function read(): array {
		$stored = get_option( self::OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();
		return array(
			'steps'                 => array_map( strval( ... ), (array) ( $stored['steps'] ?? array() ) ),
			'kind'                  => (string) ( $stored['kind'] ?? '' ),
			'country'               => (string) ( $stored['country'] ?? '' ),
			'is_finished'           => ! empty( $stored['is_finished'] ),
			'are_next_steps_closed' => ! empty( $stored['are_next_steps_closed'] ),
			'page_ids'              => array_map( intval( ... ), (array) ( $stored['page_ids'] ?? array() ) ),
		);
	}

	/**
	 * Remembers a step.
	 *
	 * @param SetupStep             $step       The step.
	 * @param bool                  $is_skipped Whether the person passed it.
	 * @param array<string, string> $answers    "kind" and "country", when they were chosen.
	 */
	public function save_step( SetupStep $step, bool $is_skipped, array $answers ): void {
		$stored = $this->read();
		// A step that was done stays done when somebody only looks at it again.
		if ( ! $is_skipped || 'done' !== ( $stored['steps'][ $step->value ] ?? '' ) ) {
			$stored['steps'][ $step->value ] = $is_skipped ? 'skipped' : 'done';
		}
		$this->write( $answers + $stored );
	}

	/**
	 * The setup is over.
	 *
	 * @param array<string, int> $page_ids Pages that it made, by their use.
	 */
	public function finish( array $page_ids ): void {
		$stored                = $this->read();
		$stored['is_finished'] = true;
		$stored['page_ids']    = $page_ids + $stored['page_ids'];
		$this->write( $stored );
	}

	/**
	 * Nobody wants to see the next steps any more.
	 */
	public function close_next_steps(): void {
		$this->write( array( 'are_next_steps_closed' => true ) + $this->read() );
	}

	/**
	 * Stores all of it. Pages of the website do not need it.
	 *
	 * @param array<string, mixed> $values New state.
	 */
	private function write( array $values ): void {
		update_option( self::OPTION, $values, false );
	}
}
