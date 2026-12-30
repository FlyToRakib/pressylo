<?php
/**
 * Give a partner an own feed.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

use Pressylo\Modules\Taxonomy\Terms;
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
 * Part of the search module.
 */
final class CreatePartnerFeed extends Action {

	/**
	 * What is needed.
	 *
	 * @param PartnerFeedRepository $feeds The partners.
	 */
	public function __construct( private readonly PartnerFeedRepository $feeds ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'seo.create_partner_feed',
			__( 'Give a partner a feed', 'pressylo' ),
			__( 'Makes an address with a random key for one partner. It is shown only once.', 'pressylo' ),
			ActionEffect::Write,
			'manage_search_access',
			InputFields::describe(
				array(
					'name'          => InputFields::text( 190, 1 ),
					'section_id'    => array( 'default' => 0 ) + InputFields::id( 0 ),
					'has_full_text' => array( 'default' => false ) + InputFields::flag(),
				),
				array( 'name' )
			),
			InputFields::describe(
				array(
					'id'  => array( 'type' => 'integer' ),
					'url' => array( 'type' => 'string' ),
				)
			),
			AuditGroup::Administration,
			is_interactive_only: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When something is wrong.
	 */
	public function run( array $input, ActionContext $context ): array {
		if ( $input['section_id'] && ! term_exists( $input['section_id'], Terms::SECTION ) ) {
			throw ActionException::invalid_input( array( 'section_id' => esc_html__( 'This section does not exist.', 'pressylo' ) ) );
		}
		if ( count( $this->feeds->find_all() ) >= PartnerFeedRepository::MOST ) {
			throw new ActionException( 'too_many', esc_html__( 'There are too many partners. Remove one first.', 'pressylo' ), 409 );
		}
		$key = bin2hex( random_bytes( 32 ) );
		$id  = $this->feeds->insert(
			array(
				'name'          => $input['name'],
				'key_hash'      => hash( 'sha256', $key ),
				'section_id'    => $input['section_id'],
				'has_full_text' => $input['has_full_text'],
				'last_used_on'  => null,
			),
			$context->actor->user_id
		);
		$context->record_change( RecordChange::create( 'partner_feed', $id, $input['name'], array(), array( 'has_full_text' => $input['has_full_text'] ) ) );
		return array(
			'id'  => $id,
			'url' => home_url( "/feed/partner/{$key}" ),
		);
	}
}
