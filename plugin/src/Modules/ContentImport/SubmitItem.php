<?php
/**
 * Another program sends an article.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\ContentImport;

use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What the program wishes never counts, only the choice of the source does. The answer comes at once, the work follows.
 */
final class SubmitItem extends Action {

	/**
	 * What is needed.
	 *
	 * @param ImportSourceRepository $table  All sources.
	 * @param ImportedItems          $items  Takes it.
	 * @param Policy                 $policy Who may do what.
	 */
	public function __construct(
		private readonly ImportSourceRepository $table,
		private readonly ImportedItems $items,
		private readonly Policy $policy,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'content_import.submit_item',
			__( 'Send an article', 'pressylo' ),
			__( 'Sends a finished article with headline and body, or material with an instruction for AI. Whether it becomes a draft or goes online depends on the source. The same external_id never makes a second article.', 'pressylo' ),
			ActionEffect::Write,
			'submit_items',
			InputFields::describe( array( 'source_id' => InputFields::id() ) + ImportFields::get(), array( 'external_id' ) ),
			InputFields::describe( ImportedItems::get_fields() ),
			AuditGroup::Editorial,
			is_audited: false,
			calls_per_minute: 60
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When the key belongs to no source, or there is nothing to work with.
	 */
	public function run( array $input, ActionContext $context ): array {
		$actor  = $context->actor;
		$source = Surface::Api === $actor->surface ? $this->table->find_by_key( $actor->surface_id ) : null;
		// A person can send a test or the lines of a table.
		if ( ! $source && isset( $input['source_id'] ) && $this->policy->can( $actor, 'manage_imports' ) ) {
			$source = $this->table->find( $input['source_id'], AccessScope::everything() );
			if ( $source && $source['is_trusted'] && ! $this->policy->can( $actor, 'trust_import_sources' ) ) {
				// It would be published with the rights of somebody else.
				throw ActionException::permission_denied();
			}
		}
		if ( ! $source || 'active' !== $source['status'] ) {
			throw new ActionException( 'no_source', esc_html__( 'This key belongs to no source, or the source is paused.', 'pressylo' ), 403 );
		}
		if ( '' === trim( $input['material'] ?? '' ) ) {
			$missing = array_filter( array( 'headline', 'body' ), static fn( string $name ): bool => '' === trim( $input[ $name ] ?? '' ) );
			if ( $missing ) {
				throw ActionException::invalid_input( array_fill_keys( $missing, esc_html__( 'Send a headline and a text, or material for AI.', 'pressylo' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Escaped here.
			}
		}
		unset( $input['source_id'] );
		list( $item, $is_new ) = $this->items->receive( $source, $input, $actor->user_id );
		if ( $is_new ) {
			$context->raise_event(
				'import_item_received',
				array(
					'item_id'   => $item['id'],
					'source_id' => $source['id'],
				)
			);
		}
		if ( $this->items->stop_flood( $source ) ) {
			$context->raise_event(
				'automatic_publishing_stopped',
				array(
					'source_id' => $source['id'],
					'name'      => $source['name'],
				)
			);
		}
		return ImportedItems::describe( $item );
	}
}
