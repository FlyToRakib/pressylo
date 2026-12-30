<?php
/**
 * Shows the words of all messages.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Notifications;

use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * In one language.
 */
final class ListMessageTemplates extends Action {

	/**
	 * What is needed.
	 *
	 * @param ExtensionRegistries $registries  All types.
	 * @param TemplateDescription $description Makes the answer.
	 */
	public function __construct(
		private readonly ExtensionRegistries $registries,
		private readonly TemplateDescription $description,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'platform.list_message_templates',
			__( 'Show the words of messages', 'pressylo' ),
			__( 'Lists the words of all notifications and emails in one language.', 'pressylo' ),
			ActionEffect::Read,
			'manage_settings',
			InputFields::describe( array( 'language' => TemplateDescription::get_key_fields()['language'] ) ),
			InputFields::describe( array( 'items' => InputFields::describe_list( TemplateDescription::get_fields() ) ) ),
			is_interactive_only: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Language.
	 * @param ActionContext        $context Who is asking.
	 * @return array{items: list<array<string, mixed>>}
	 */
	public function run( array $input, ActionContext $context ): array {
		$items = array();
		foreach ( $this->registries->notification_types->get_all() as $type ) {
			foreach ( array( NotificationWriter::APP, NotificationWriter::EMAIL ) as $channel ) {
				$items[] = $this->description->describe( $type, $channel, $input['language'] );
			}
		}
		return array( 'items' => $items );
	}
}
