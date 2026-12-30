<?php
/**
 * Action: how many readers there are.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Readers;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Theme\PublicPages;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For the top of the list.
 */
final class GetReaderNumbers extends Action {

	/**
	 * What is needed.
	 *
	 * @param ReaderRepository $readers All of them.
	 * @param PublicPages      $pages   Address of the page for readers.
	 */
	public function __construct(
		private readonly ReaderRepository $readers,
		private readonly PublicPages $pages,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'readers.get_reader_numbers',
			__( 'Count readers', 'pressylo' ),
			__( 'Tells how many readers have an account and how many are new, and whether new ones can come.', 'pressylo' ),
			ActionEffect::Read,
			'manage_readers',
			InputFields::describe( array() ),
			InputFields::describe(
				array(
					'active'               => array( 'type' => 'integer' ),
					'new_in_30_days'       => array( 'type' => 'integer' ),
					'is_registration_open' => InputFields::flag(),
					'account_url'          => array( 'type' => 'string' ),
					'settings_url'         => array( 'type' => 'string' ),
				)
			)
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- They are the same for everybody who may see them.
		$count = $this->readers->count( gmdate( 'Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS ) );
		return array(
			'active'               => $count['active'],
			'new_in_30_days'       => $count['new'],
			'is_registration_open' => Readers::is_open(),
			'account_url'          => $this->pages->get_url( 'account' ),
			'settings_url'         => current_user_can( 'manage_options' ) ? admin_url( 'options-general.php' ) : '',
		);
	}
}
