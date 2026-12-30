<?php
/**
 * Cuts a picture.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\MediaLibrary;

use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The result is a new file. The original stays, because other articles may show
 * it.
 */
final class CropMedia extends Action {

	/**
	 * What is needed.
	 *
	 * @param MediaItems $items Reads and saves files.
	 * @param MediaScope $scope Who may change which.
	 */
	public function __construct(
		private readonly MediaItems $items,
		private readonly MediaScope $scope,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		$number = array(
			'type'    => 'integer',
			'minimum' => 0,
			'maximum' => 100000,
		);
		$size   = array( 'minimum' => 1 ) + $number;
		return new ActionDefinition(
			'media_library.crop_media',
			__( 'Crop a picture', 'pressylo' ),
			__( 'Makes a new picture from a part of another one. Numbers are pixels of the full size.', 'pressylo' ),
			ActionEffect::Write,
			'upload_media',
			InputFields::describe(
				array(
					'attachment_id' => InputFields::id(),
					'x'             => $number,
					'y'             => $number,
					'width'         => $size,
					'height'        => $size,
				)
			),
			InputFields::describe( MediaItems::get_fields() ),
			AuditGroup::Editorial,
			saves_itself: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When it is no picture, or the part lies outside.
	 */
	public function run( array $input, ActionContext $context ): array {
		$id     = $input['attachment_id'];
		$source = $this->items->find( array( $id ), AccessScope::everything() )[ $id ];
		$path   = get_attached_file( $id );
		$editor = 'image' === $source['media_type'] && $path ? wp_get_image_editor( $path ) : null;
		if ( ! $editor || is_wp_error( $editor ) ) {
			throw new ActionException( 'not_a_picture', esc_html__( 'This file cannot be cropped.', 'pressylo' ), 409 );
		}
		$size = $editor->get_size();
		if ( ! $size || $input['x'] + $input['width'] > $size['width'] || $input['y'] + $input['height'] > $size['height'] ) {
			throw ActionException::invalid_input( array( 'width' => esc_html__( 'This part lies outside of the picture.', 'pressylo' ) ) );
		}
		$folder = wp_upload_dir();
		$name   = wp_unique_filename( $folder['path'], pathinfo( (string) $path, PATHINFO_FILENAME ) . '-crop.' . pathinfo( (string) $path, PATHINFO_EXTENSION ) );
		$result = $editor->crop( $input['x'], $input['y'], $input['width'], $input['height'] );
		$saved  = is_wp_error( $result ) ? $result : $editor->save( "{$folder['path']}/{$name}" );
		if ( is_wp_error( $saved ) ) {
			throw new ActionException( 'not_saved', esc_html( $saved->get_error_message() ), 409 );
		}
		$post   = get_post( $id );
		$new_id = wp_insert_attachment(
			wp_slash(
				array(
					'post_title'     => $post->post_title ?? '',
					'post_excerpt'   => $post->post_excerpt ?? '',
					'post_mime_type' => $saved['mime-type'],
					'post_author'    => $context->actor->user_id,
				)
			),
			$saved['path'],
			0,
			true
		);
		if ( is_wp_error( $new_id ) ) {
			wp_delete_file( $saved['path'] );
			throw new ActionException( 'not_saved', esc_html( $new_id->get_error_message() ), 409 );
		}
		require_once ABSPATH . 'wp-admin/includes/image.php';
		wp_update_attachment_metadata( $new_id, wp_generate_attachment_metadata( $new_id, $saved['path'] ) );
		$everything = AccessScope::everything();
		$this->items->save(
			$this->items->find( array( $new_id ), $everything )[ $new_id ],
			array(
				'alt_text' => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
				'focal_x'  => 50,
				'focal_y'  => 50,
			) + array_intersect_key( $source, array_flip( array( 'credit', 'source_name', 'licence', 'licence_ends_on' ) ) )
		);
		$context->record_change( RecordChange::create( 'attachment', $new_id, get_the_title( $new_id ), array(), array( 'cropped_from' => $id ) ) );
		return $this->items->describe_all( array_values( $this->items->find( array( $new_id ), $everything ) ) )[0];
	}
}
