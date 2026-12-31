<?php
/**
 * Shows how a page is arranged.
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
 * What is being prepared, or else what readers see.
 */
final class GetFrontPage extends Action {

	/**
	 * What is needed.
	 *
	 * @param PagePlanDescription $description What the planner shows.
	 */
	public function __construct( private readonly PagePlanDescription $description ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'front_page.get_front_page',
			__( 'Show the front page', 'pressylo' ),
			__( 'Shows zones, looks and articles of the front page or of a section page, as they are being prepared.', 'pressylo' ),
			ActionEffect::Read,
			'manage_front_page',
			InputFields::describe( array( 'page_key' => PagePlanDescription::get_key_field() ), array() ),
			PagePlanDescription::get_schema()
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When there is no such page.
	 */
	public function run( array $input, ActionContext $context ): array {
		$page = PlannedPage::from_key( $input['page_key'] );
		$page->check_access( $context->scope );
		return $this->description->describe( $page, $context->actor );
	}
}
