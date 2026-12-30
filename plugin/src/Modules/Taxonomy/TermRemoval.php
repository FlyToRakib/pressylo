<?php
/**
 * Removes a section or topic without leaving articles behind.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Taxonomy;

use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Audit\RecordChange;
use Pressylo\Platform\Jobs\JobRunner;
use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * There can be a hundred thousand articles in it, so a job moves them. Until
 * then the term is marked, and nobody can choose or change it.
 */
final class TermRemoval {

	/**
	 * What is needed.
	 *
	 * @param JobRunner $jobs Long work.
	 */
	public function __construct( private readonly JobRunner $jobs ) {
	}

	/**
	 * Begins to remove a term.
	 *
	 * @param WP_Term       $term        It.
	 * @param WP_Term|null  $replacement Where its articles go.
	 * @param ActionContext $context     Who is asking.
	 * @throws ActionException When both are the same.
	 */
	public function start( WP_Term $term, ?WP_Term $replacement, ActionContext $context ): void {
		if ( $replacement && $replacement->term_id === $term->term_id ) {
			throw new ActionException( 'same_record', esc_html__( 'Please choose another one for the articles.', 'pressylo' ), 409 );
		}
		update_term_meta( $term->term_id, Terms::MOVES_TO, $replacement->term_id ?? 0 );
		$this->jobs->add(
			RemoveTermJob::KEY,
			array(
				'taxonomy'       => $term->taxonomy,
				'term_id'        => $term->term_id,
				'replacement_id' => $replacement->term_id ?? 0,
			),
			$context->actor->user_id,
			JobRunner::PRIORITY_URGENT
		);
		$context->record_change( RecordChange::create( $term->taxonomy, $term->term_id, Terms::get_name( $term ), Terms::describe_for_log( $term ), $replacement ? array( 'replaced_by' => Terms::get_name( $replacement ) ) : array() ) );
	}
}
