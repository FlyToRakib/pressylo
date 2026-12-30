<?php
/**
 * Action "front_page.update_menu".
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\FrontPage;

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
 * The whole menu at once.
 */
final class UpdateMenu extends Action {

	/**
	 * What is needed.
	 *
	 * @param SiteMenus $menus Reads and saves menus.
	 */
	public function __construct( private readonly SiteMenus $menus ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'front_page.update_menu',
			__( 'Change a menu', 'pressylo' ),
			__( 'Replaces the entries at one place of the theme. Without entries the theme fills the place by itself.', 'pressylo' ),
			ActionEffect::Write,
			'manage_menus',
			InputFields::describe(
				array(
					'place'   => InputFields::text( 100, 1 ),
					'version' => InputFields::id( 0 ),
					'name'    => InputFields::text( 80 ),
					'items'   => array(
						'type'     => 'array',
						'maxItems' => SiteMenus::MOST_ITEMS,
						'items'    => InputFields::describe( SiteMenus::get_item_fields( true ), array( 'kind' ) ),
					),
				),
				array( 'place', 'version', 'items' )
			),
			InputFields::describe( SiteMenus::get_fields() ),
			AuditGroup::Editorial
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
		$before = $this->menus->find( $input['place'], $input['version'] );
		$after  = $this->menus->save( $input['place'], sanitize_text_field( $input['name'] ?? '' ), $input['items'] );
		$context->record_change( RecordChange::create( 'menu', 0, $before['label'], array( 'items' => array_column( $before['items'], 'title' ) ), array( 'items' => array_column( $after['items'], 'title' ) ) ) );
		$context->raise_event( 'menu_updated', array( 'place' => $input['place'] ) );
		return $after;
	}
}
