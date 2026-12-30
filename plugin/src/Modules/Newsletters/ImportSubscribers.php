<?php
/**
 * Action: add people from a file.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Newsletters;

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
 * Only people who agreed. Those who left stay away.
 */
final class ImportSubscribers extends Action {

	/**
	 * What is needed.
	 *
	 * @param Subscribers $subscribers Their rules.
	 */
	public function __construct( private readonly Subscribers $subscribers ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'newsletters.import_subscribers',
			__( 'Add subscribers from a file', 'pressylo' ),
			__( 'Adds people who agreed to a newsletter somewhere else. You must say how they agreed.', 'pressylo' ),
			ActionEffect::Write,
			'manage_newsletters',
			InputFields::describe(
				array(
					'people'         => array(
						'type'     => 'array',
						'minItems' => 1,
						'maxItems' => 200,
						'items'    => InputFields::describe(
							array(
								'email' => InputFields::text( 200 ),
								'name'  => InputFields::text( 200 ),
							)
						),
					),
					'newsletter_ids' => InputFields::ids( 30, 1 ),
					'consent_text'   => InputFields::text( 400, 10 ),
				)
			),
			InputFields::describe(
				array(
					'added_count'   => array( 'type' => 'integer' ),
					'skipped_count' => array( 'type' => 'integer' ),
					'wrong'         => array(
						'type'  => 'array',
						'items' => array( 'type' => 'string' ),
					),
				)
			),
			AuditGroup::Security,
			is_interactive_only: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When the newsletter does not exist.
	 */
	public function run( array $input, ActionContext $context ): array {
		$newsletters = $this->subscribers->get_open( $input['newsletter_ids'] );
		if ( ! $newsletters ) {
			throw ActionException::invalid_input( array( 'newsletter_ids' => esc_html__( 'Please choose a newsletter.', 'pressylo' ) ) );
		}
		$result = $this->subscribers->import( $input['people'], array_keys( $newsletters ), sanitize_text_field( $input['consent_text'] ) );
		$context->record_change( RecordChange::create( 'subscriber', 0, implode( ', ', $newsletters ), array(), array( 'added_count' => $result['added_count'] ) ) );
		return $result;
	}
}
