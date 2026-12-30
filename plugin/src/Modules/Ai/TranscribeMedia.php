<?php
/**
 * Writes down what is said in a recording.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Modules\MediaLibrary\MediaItems;
use Pressylo\Modules\MediaLibrary\MediaScope;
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
 * An interview becomes a text.
 */
final class TranscribeMedia extends Action {

	/**
	 * More is not taken by the services.
	 */
	private const MOST_BYTES = 24 * MB_IN_BYTES;

	/**
	 * What is needed.
	 *
	 * @param AiCalls    $calls Asks the service.
	 * @param MediaItems $items Finds files.
	 * @param MediaScope $scope Whose files.
	 */
	public function __construct(
		private readonly AiCalls $calls,
		private readonly MediaItems $items,
		private readonly MediaScope $scope,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'ai.transcribe_media',
			__( 'Write down a recording', 'pressylo' ),
			__( 'Writes down what is said in a sound or video file of the library.', 'pressylo' ),
			ActionEffect::Write,
			'use_ai',
			InputFields::describe( array( 'attachment_id' => InputFields::id() ) ),
			InputFields::describe( array( 'text' => array( 'type' => 'string' ) ) ),
			AuditGroup::Editorial,
			is_audited: false,
			calls_per_minute: 20,
			saves_itself: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When the file does not fit.
	 */
	public function run( array $input, ActionContext $context ): array {
		$id = $input['attachment_id'];
		$this->items->find( array( $id ), $this->scope->get( $context->actor ) );
		$path = (string) get_attached_file( $id );
		$kind = (string) get_post_mime_type( $id );
		if ( 1 !== preg_match( '/^(audio|video)\//', $kind ) || ! is_file( $path ) ) {
			throw new ActionException( 'ai_not_possible', esc_html__( 'This is no recording.', 'pressylo' ), 409 );
		}
		if ( filesize( $path ) > self::MOST_BYTES ) {
			/* translators: %s: a size such as "24 MB". */
			throw new ActionException( 'file_too_large', esc_html( sprintf( __( 'A recording may have at most %s. Please cut it into parts.', 'pressylo' ), (string) size_format( self::MOST_BYTES ) ) ), 409 );
		}
		$facts = wp_get_attachment_metadata( $id );
		$text  = $this->calls->transcribe(
			array(
				'name'      => basename( $path ),
				'mime_type' => $kind,
				'data'      => (string) file_get_contents( $path ), // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A file of the media library.
				'seconds'   => is_array( $facts ) ? (int) ( $facts['length'] ?? 0 ) : 0,
			),
			$context->actor->user_id
		);
		return array( 'text' => AiText::clean_paragraphs( $text ) );
	}
}
