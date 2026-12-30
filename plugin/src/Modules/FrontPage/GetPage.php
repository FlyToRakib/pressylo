<?php
/**
 * Action "front_page.get_page".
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

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * With its text.
 */
final class GetPage extends Action {

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'front_page.get_page',
			__( 'Show a page', 'pressylo' ),
			__( 'Shows one page with its text.', 'pressylo' ),
			ActionEffect::Read,
			'manage_pages',
			InputFields::describe( array( 'page_id' => InputFields::id() ) ),
			InputFields::describe( SitePages::get_fields() )
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When it does not exist.
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Everybody with this permission sees all pages.
		return SitePages::describe( SitePages::find( $input['page_id'] ) );
	}
}
