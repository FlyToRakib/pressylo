<?php
/**
 * Shows how a message will look.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Notifications;

use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\NotificationType;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Mail\EmailLayout;
use Pressylo\Platform\Mail\EmailMessage;
use Pressylo\Platform\Newsroom\NewsroomAddress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * With the name of each placeholder as its value.
 */
final class PreviewMessageTemplate extends Action {

	/**
	 * What is needed.
	 *
	 * @param ExtensionRegistries $registries All types.
	 * @param NotificationWriter  $writer     Fills the words.
	 * @param EmailLayout         $layout     Design of emails.
	 * @param NewsroomAddress     $address    Address of the button.
	 */
	public function __construct(
		private readonly ExtensionRegistries $registries,
		private readonly NotificationWriter $writer,
		private readonly EmailLayout $layout,
		private readonly NewsroomAddress $address,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		$text = array( 'type' => 'string' );
		return new ActionDefinition(
			'platform.preview_message_template',
			__( 'Preview the words of a message', 'pressylo' ),
			__( 'Shows a notification or email with examples, before the words are saved.', 'pressylo' ),
			ActionEffect::Read,
			'manage_settings',
			InputFields::describe(
				TemplateDescription::get_key_fields() + array(
					'subject' => InputFields::text( 190, 1 ),
					'body'    => InputFields::text( 5000 ),
				),
				array( 'type', 'channel', 'language', 'subject' )
			),
			InputFields::describe(
				array(
					'title' => $text,
					'text'  => $text,
					'page'  => $text,
				)
			),
			is_interactive_only: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Words.
	 * @param ActionContext        $context Who is asking.
	 * @return array{title: string, text: string, page: string}
	 * @throws ActionException When there is no such message.
	 */
	public function run( array $input, ActionContext $context ): array {
		$type = $this->registries->notification_types->find( $input['type'] );
		if ( ! $type instanceof NotificationType ) {
			throw ActionException::not_found();
		}
		$words = $this->writer->fill( array( wp_strip_all_tags( $input['subject'] ), wp_strip_all_tags( $input['body'] ) ), $type->get_placeholders(), $context->actor->name );
		$page  = '';
		if ( NotificationWriter::EMAIL === $input['channel'] ) {
			$lines = array_values( array_filter( array_map( trim( ... ), explode( "\n\n", (string) preg_replace( '/\n\s*\n/', "\n\n", $words['text'] ) ) ) ) );
			$page  = $this->layout->create_page( new EmailMessage( '', $type->get_key(), $input['language'], $words['title'], $lines, __( 'Open the Newsroom', 'pressylo' ), $this->address->get_url() ) );
		}
		return $words + array( 'page' => $page );
	}
}
