<?php
/**
 * Action: what can stand in the audit log.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Audit;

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
 * For the filter of the log.
 */
final class ListAuditedActions extends Action {

	/**
	 * What is needed.
	 *
	 * @param ExtensionRegistries $registries All actions.
	 */
	public function __construct( private readonly ExtensionRegistries $registries ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		$text = array( 'type' => 'string' );
		return new ActionDefinition(
			'platform.list_audited_actions',
			__( 'Show what the audit log knows', 'pressylo' ),
			__( 'Lists the actions that are written into the audit log.', 'pressylo' ),
			ActionEffect::Read,
			'view_audit_log',
			InputFields::describe( array() ),
			InputFields::describe(
				array(
					'actions' => InputFields::describe_list(
						array(
							'key'   => $text,
							'label' => $text,
						)
					),
				)
			)
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Nothing.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array {
		$labels = WordPressChanges::get_labels();
		foreach ( $this->registries->actions->get_all() as $action ) {
			$definition = $action->get_definition();
			if ( $definition->audit_group && $definition->is_audited ) {
				$labels[ $definition->name ] = $definition->label;
			}
		}
		asort( $labels, SORT_NATURAL | SORT_FLAG_CASE );
		return array(
			'actions' => array_map(
				static fn( string $key, string $label ): array => array(
					'key'   => $key,
					'label' => $label,
				),
				array_keys( $labels ),
				$labels
			),
		);
	}
}
