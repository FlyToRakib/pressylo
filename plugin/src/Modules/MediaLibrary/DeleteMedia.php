<?php
/**
 * Deletes files forever.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\MediaLibrary;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;
use Pressylo\Platform\Data\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Never one that an article shows, so no hole appears in the newspaper.
 */
final class DeleteMedia extends Action {

	/**
	 * What is needed.
	 *
	 * @param MediaItems         $items    Reads files.
	 * @param MediaUseRepository $uses     Which article shows which file.
	 * @param MediaScope         $scope    Who may delete which.
	 * @param Database           $database Files are deleted after everything is saved.
	 */
	public function __construct(
		private readonly MediaItems $items,
		private readonly MediaUseRepository $uses,
		private readonly MediaScope $scope,
		private readonly Database $database,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'media_library.delete_media',
			__( 'Delete media', 'pressylo' ),
			__( 'Deletes files forever. Files that an article or a page shows are refused.', 'pressylo' ),
			ActionEffect::Destructive,
			'upload_media',
			InputFields::describe( array( 'attachment_ids' => InputFields::ids( 100, 1 ) ) ),
			InputFields::describe( array( 'deleted_count' => array( 'type' => 'integer' ) ) ),
			AuditGroup::Editorial,
			is_interactive_only: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When one is missing or in use.
	 */
	public function run( array $input, ActionContext $context ): array {
		$ids = array_values( array_unique( $input['attachment_ids'] ) );
		$this->items->find( $ids, $this->scope->get( $context->actor ) );
		foreach ( $ids as $id ) {
			/**
			 * Whether something besides articles needs a file.
			 *
			 * @since 1.0.0
			 *
			 * @param string $reason Why it cannot be deleted. Empty when it can.
			 * @param int    $id     The file.
			 */
			$reason = (string) apply_filters( 'pressylo_media_delete_problem', '', $id );
			if ( '' !== $reason ) {
				throw new ActionException( 'media_in_use', esc_html( $reason ), 409, array( 'attachment_id' => $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- A number.
			}
			if ( $this->uses->count_articles( $id ) > 0 ) {
				/* translators: %s: title of a file. */
				throw new ActionException( 'media_in_use', esc_html( sprintf( __( '"%s" is used in an article, so it cannot be deleted.', 'pressylo' ), get_the_title( $id ) ) ), 409, array( 'attachment_id' => $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- A number.
			}
			$others = $this->uses->find_elsewhere( $id, MediaFiles::read( $id )->get_paths() );
			if ( $others ) {
				/* translators: 1: title of a file, 2: title of a page. */
				throw new ActionException( 'media_in_use', esc_html( sprintf( __( '"%1$s" is used in "%2$s", so it cannot be deleted.', 'pressylo' ), get_the_title( $id ), get_the_title( $others[0] ) ) ), 409, array( 'attachment_id' => $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- A number.
			}
			$context->record_change( RecordChange::create( 'attachment', $id, get_the_title( $id ), array( 'file_name' => wp_basename( (string) get_attached_file( $id ) ) ), array() ) );
		}
		// A deleted file cannot come back when something fails later.
		$this->database->after_commit(
			static function () use ( $ids ): void {
				foreach ( $ids as $id ) {
					wp_delete_attachment( $id, true );
				}
			}
		);
		return array( 'deleted_count' => count( $ids ) );
	}
}
