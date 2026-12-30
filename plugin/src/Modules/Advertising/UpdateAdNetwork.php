<?php
/**
 * Connect an ad network.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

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
 * Part of advertising.
 */
final class UpdateAdNetwork extends Action {

	/**
	 * What is needed.
	 *
	 * @param AdNetworkFacts $facts    What is answered.
	 * @param AdNetworks     $networks Saves it.
	 */
	public function __construct(
		private readonly AdNetworkFacts $facts,
		private readonly AdNetworks $networks,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'advertising.update_ad_network',
			__( 'Connect an ad network', 'pressylo' ),
			__( 'Saves the number of our account at an ad network. Empty disconnects it.', 'pressylo' ),
			ActionEffect::Write,
			'manage_ad_networks',
			InputFields::describe(
				array(
					'network' => InputFields::text( 40, 1 ),
					'account' => array( 'maxLength' => 60 ) + array( 'type' => 'string' ),
				)
			),
			InputFields::describe(
				array(
					'networks' => InputFields::describe_list(
						array(
							'key'           => array( 'type' => 'string' ),
							'label'         => array( 'type' => 'string' ),
							'account'       => array( 'type' => 'string' ),
							'account_label' => array( 'type' => 'string' ),
							'account_help'  => array( 'type' => 'string' ),
							'unit_label'    => array( 'type' => 'string' ),
							'unit_help'     => array( 'type' => 'string' ),
						)
					),
					'ads_txt'  => InputFields::describe(
						array(
							'own_text' => array( 'type' => 'string' ),
							'text'     => array( 'type' => 'string' ),
							'url'      => array( 'type' => 'string' ),
							'problems' => array(
								'type'  => 'array',
								'items' => array( 'type' => 'string' ),
							),
						)
					),
				)
			),
			AuditGroup::Money
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When the number cannot be right.
	 */
	public function run( array $input, ActionContext $context ): array {
		$network = $this->networks->find( $input['network'] ) ?? throw ActionException::not_found();
		$account = trim( $input['account'] );
		if ( '' !== $account && 1 !== preg_match( '~^(?:' . $network->account_pattern . ')$~D', $account ) ) {
			throw ActionException::invalid_input( array( 'account' => esc_html( $network->account_help ) ) );
		}
		$before = $this->networks->get_account( $network->key );
		$this->networks->save_account( $network->key, $account );
		$context->record_change( RecordChange::create( 'ad_network', 0, $network->label, array( 'account' => $before ), array( 'account' => $account ) ) );
		$context->raise_event( 'ad_network_updated', array( 'network' => $network->key ) );
		return $this->facts->describe();
	}
}
