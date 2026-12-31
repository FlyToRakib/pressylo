<?php
/**
 * Moves the Newsroom or the area for readers to another address.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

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
 * Old addresses lead to the new one.
 */
final class UpdatePageAddress extends Action {

	/**
	 * What is needed.
	 *
	 * @param PageAddresses $pages     The two addresses.
	 * @param SiteAddresses $addresses Addresses of articles, for the answer.
	 */
	public function __construct(
		private readonly PageAddresses $pages,
		private readonly SiteAddresses $addresses,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'articles.update_page_address',
			__( 'Change the address of a page', 'pressylo' ),
			__( 'Moves the Newsroom or the area for readers to another address. The old address leads to the new one.', 'pressylo' ),
			ActionEffect::Write,
			'manage_settings',
			InputFields::describe(
				array(
					'page' => InputFields::choice( array( PageAddresses::NEWSROOM, PageAddresses::ACCOUNT ) ),
					'base' => array(
						'type'      => 'string',
						'maxLength' => 40,
					),
				),
				array( 'page', 'base' )
			),
			GetAddressSettings::get_output_schema(),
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
	 * @throws ActionException When the address is taken.
	 */
	public function run( array $input, ActionContext $context ): array {
		$before = array_column( $this->pages->get_all(), 'base', 'key' )[ $input['page'] ] ?? '';
		if ( '' === $before ) {
			throw ActionException::not_found();
		}
		if ( $input['base'] !== $before ) {
			$conflict = $this->pages->find_conflict( $input['page'], $input['base'] );
			if ( '' !== $conflict ) {
				throw ActionException::invalid_input( array( 'base' => esc_html( $conflict ) ) );
			}
			$this->pages->change( $input['page'], $input['base'] );
			$label = PageAddresses::NEWSROOM === $input['page'] ? __( 'Address of the Newsroom', 'pressylo' ) : __( 'Address of the area for readers', 'pressylo' );
			$context->record_change( RecordChange::create( 'addresses', 0, $label, array( 'base' => $before ), array( 'base' => $input['base'] ) ) );
		}
		return GetAddressSettings::describe( $this->addresses, $this->pages );
	}
}
