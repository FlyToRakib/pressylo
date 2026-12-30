<?php
/**
 * Changes the words of a message.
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
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Two empty texts bring the standard words back.
 */
final class UpdateMessageTemplate extends Action {

	/**
	 * What is needed.
	 *
	 * @param ExtensionRegistries       $registries  All types.
	 * @param MessageTemplateRepository $templates   Changed words.
	 * @param TemplateDescription       $description Makes the answer.
	 */
	public function __construct(
		private readonly ExtensionRegistries $registries,
		private readonly MessageTemplateRepository $templates,
		private readonly TemplateDescription $description,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'platform.update_message_template',
			__( 'Change the words of a message', 'pressylo' ),
			__( 'Changes title and text of a notification or email in one language.', 'pressylo' ),
			ActionEffect::Write,
			'manage_settings',
			InputFields::describe(
				TemplateDescription::get_key_fields() + array(
					'subject' => InputFields::text( 190 ),
					'body'    => InputFields::text( 5000 ),
				),
				array( 'type', 'channel', 'language' )
			),
			InputFields::describe( TemplateDescription::get_fields() ),
			AuditGroup::Administration,
			is_interactive_only: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   New words.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When there is no such message, or its title is missing.
	 */
	public function run( array $input, ActionContext $context ): array {
		$type = $this->registries->notification_types->find( $input['type'] );
		if ( ! $type instanceof NotificationType ) {
			throw ActionException::not_found();
		}
		$subject = trim( (string) preg_replace( '/\s+/', ' ', wp_strip_all_tags( $input['subject'] ) ) );
		$body    = trim( wp_strip_all_tags( $input['body'] ) );
		if ( '' === $subject && '' !== $body ) {
			throw ActionException::invalid_input( array( 'subject' => esc_html__( 'Enter a title.', 'pressylo' ) ) );
		}
		$before = $this->description->describe( $type, $input['channel'], $input['language'] );
		$this->templates->save( $type->get_key(), $input['channel'], $input['language'], $subject, $body );
		$after = $this->description->describe( $type, $input['channel'], $input['language'] );
		$words = array_flip( array( 'subject', 'body' ) );
		$context->record_change( RecordChange::create( 'message_template', 0, "{$type->get_label()} ({$input['language']})", array_intersect_key( $before, $words ), array_intersect_key( $after, $words ) ) );
		return $after;
	}
}
