<?php
/**
 * Show ad networks.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Part of advertising.
 */
final class GetAdNetworks extends Action {

	/**
	 * What is needed.
	 *
	 * @param AdNetworkFacts $facts What is answered.
	 */
	public function __construct( private readonly AdNetworkFacts $facts ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'advertising.get_ad_networks',
			__( 'Show ad networks', 'pressylo' ),
			__( 'Shows which ad networks are connected and what ads.txt says.', 'pressylo' ),
			ActionEffect::Read,
			'manage_campaigns',
			InputFields::describe( array() ),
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
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Nothing is asked.
		return $this->facts->describe();
	}
}
