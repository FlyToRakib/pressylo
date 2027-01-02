<?php
/**
 * Puts a new file in the place of another one.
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
use Pressylo\Platform\Brand\Brand;
use Pressylo\Platform\Jobs\JobRunner;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every article shows the new file, because the number of the file stays.
 * Addresses inside of texts follow in the background.
 */
final class ReplaceMedia extends Action {

	private const MOST_ARTICLES = 50;

	/**
	 * What is needed.
	 *
	 * @param MediaItems         $items Reads files.
	 * @param MediaUseRepository $uses  Which article shows which file.
	 * @param MediaScope         $scope Who may change which.
	 * @param JobRunner          $jobs  Changes the texts.
	 * @param Brand              $brand Knows logos and icons.
	 */
	public function __construct(
		private readonly MediaItems $items,
		private readonly MediaUseRepository $uses,
		private readonly MediaScope $scope,
		private readonly JobRunner $jobs,
		private readonly Brand $brand,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'media_library.replace_media',
			__( 'Replace a file', 'pressylo' ),
			__( 'Puts a file that was just uploaded in the place of another one. All articles show the new one. Words, credit and licence stay. The old file is deleted after a day.', 'pressylo' ),
			ActionEffect::Write,
			'upload_media',
			InputFields::describe(
				array(
					'attachment_id'  => InputFields::id(),
					'replacement_id' => InputFields::id(),
				)
			),
			InputFields::describe( MediaItems::get_fields() ),
			AuditGroup::Editorial
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When one is missing, in use or of another kind.
	 */
	public function run( array $input, ActionContext $context ): array {
		$id    = $input['attachment_id'];
		$other = $input['replacement_id'];
		$scope = $this->scope->get( $context->actor );
		$found = $this->items->find( array( $id, $other ), $scope );
		if ( $id === $other || $found[ $id ]['media_type'] !== $found[ $other ]['media_type'] ) {
			throw ActionException::invalid_input( array( 'replacement_id' => esc_html__( 'Please choose a file of the same kind.', 'pressylo' ) ) );
		}
		$this->check_uses( $id, $context );
		if ( $this->uses->count_articles( $other ) > 0 ) {
			throw new ActionException( 'media_in_use', esc_html__( 'The new file is already used in an article.', 'pressylo' ), 409 );
		}
		$old = MediaFiles::read( $id );
		$new = MediaFiles::read( $other );
		if ( '' === $new->path ) {
			throw ActionException::not_found();
		}
		$new->assign_to( $id );
		// Without its files, nothing of the new one is deleted.
		delete_post_meta( $other, '_wp_attached_file' );
		delete_post_meta( $other, '_wp_attachment_metadata' );
		wp_delete_attachment( $other, true );
		WebsitePictures::restore_brand( $this->brand );
		$this->jobs->add(
			ReplaceMediaJob::KEY,
			array(
				'attachment_id' => $id,
				'paths'         => $old->map_to( $new ),
			),
			$context->actor->user_id
		);
		$context->record_change( RecordChange::create( 'attachment', $id, get_the_title( $id ), array( 'file_name' => wp_basename( $old->path ) ), array( 'file_name' => wp_basename( $new->path ) ) ) );
		$context->raise_event(
			'media_updated',
			array(
				'attachment_ids' => array( $id ),
				'is_replaced'    => true,
			)
		);
		return $this->items->describe_all( array_values( $this->items->find( array( $id ), $scope ) ) )[0];
	}

	/**
	 * Another picture is a change of every article that shows it.
	 *
	 * @param int           $id      The file.
	 * @param ActionContext $context Who is asking.
	 * @throws ActionException When it stands where the person may change nothing.
	 */
	private function check_uses( int $id, ActionContext $context ): void {
		/**
		 * Whether a file must stay as it is, for example in an approved ad.
		 *
		 * @since 1.0.0
		 *
		 * @param string $reason Why it cannot be replaced. Empty when it can.
		 * @param int    $id     The file.
		 */
		$reason = (string) apply_filters( 'pressylo_media_replace_problem', '', $id );
		if ( '' !== $reason ) {
			throw new ActionException( 'media_in_use', esc_html( $reason ), 409 );
		}
		if ( $this->scope->get( $context->actor )->is_everything ) {
			return;
		}
		$articles = array( ...$this->uses->get_articles( $id, self::MOST_ARTICLES + 1 ), ...$this->uses->find_elsewhere( $id, MediaFiles::read( $id )->get_paths() ) );
		$others   = array_filter( $articles, static fn( int $article_id ): bool => ! user_can( $context->actor->user_id, 'edit_post', $article_id ) );
		if ( $others || count( $articles ) > self::MOST_ARTICLES ) {
			throw new ActionException( 'media_in_use', esc_html__( 'This file is used in an article that you may not change. Please ask an editor.', 'pressylo' ), 409 );
		}
	}
}
