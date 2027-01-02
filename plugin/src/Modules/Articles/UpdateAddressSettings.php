<?php
/**
 * Changes how addresses of articles look.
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
 * Old addresses lead to the new ones, so no link breaks.
 */
final class UpdateAddressSettings extends Action {

	/**
	 * What is needed.
	 *
	 * @param SiteAddresses $addresses The addresses.
	 * @param PageAddresses $pages     Other addresses, for the answer.
	 * @param ServerRules   $rules     Tells whether the server can show them.
	 */
	public function __construct(
		private readonly SiteAddresses $addresses,
		private readonly PageAddresses $pages,
		private readonly ServerRules $rules,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'articles.update_address_settings',
			__( 'Change the addresses', 'pressylo' ),
			__( 'Changes the form of the addresses of all articles, sections and topics. Old addresses forward to the new ones.', 'pressylo' ),
			ActionEffect::Write,
			'manage_settings',
			InputFields::describe( array( 'style' => InputFields::choice( array_column( AddressStyle::cases(), 'value' ) ) ) ),
			GetAddressSettings::get_output_schema(),
			AuditGroup::Administration,
			needs_confirmation: true,
			is_interactive_only: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When the server cannot show readable addresses.
	 */
	public function run( array $input, ActionContext $context ): array {
		$before = $this->addresses->get_style();
		$style  = AddressStyle::from( $input['style'] );
		if ( $style !== $before ) {
			if ( ! $this->rules->prepare() ) {
				throw new ActionException( 'server_rules_missing', esc_html__( 'Your server cannot show readable addresses yet. Ask your hosting company to switch on “URL rewriting”. Until then, choose “As WordPress is set”.', 'pressylo' ), 409 );
			}
			$this->addresses->change_style( $style );
			$context->record_change( RecordChange::create( 'addresses', 0, __( 'Addresses of articles', 'pressylo' ), array( 'style' => $before->value ), array( 'style' => $style->value ) ) );
		}
		return GetAddressSettings::describe( $this->addresses, $this->pages );
	}
}
