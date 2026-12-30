<?php
/**
 * Action "front_page.list_menus".
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\FrontPage;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * By the places of the theme.
 */
final class ListMenus extends Action {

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
			'front_page.list_menus',
			__( 'Show menus', 'pressylo' ),
			__( 'Shows each place for a menu in the theme with its entries.', 'pressylo' ),
			ActionEffect::Read,
			'manage_menus',
			InputFields::describe( array() ),
			InputFields::describe( array( 'menus' => InputFields::describe_list( SiteMenus::get_fields() ) ) )
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Everybody with this permission sees all menus.
		return array( 'menus' => $this->menus->describe_all() );
	}
}
