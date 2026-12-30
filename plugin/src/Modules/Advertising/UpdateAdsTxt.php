<?php
/**
 * Change ads.txt.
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
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Part of advertising.
 */
final class UpdateAdsTxt extends Action {

	/**
	 * What is needed.
	 *
	 * @param AdNetworkFacts $facts What is answered.
	 * @param AdsTxt         $file  Saves it.
	 */
	public function __construct(
		private readonly AdNetworkFacts $facts,
		private readonly AdsTxt $file,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'advertising.update_ads_txt',
			__( 'Change ads.txt', 'pressylo' ),
			__( 'Saves lines for ads.txt. Lines of connected networks are added by themselves.', 'pressylo' ),
			ActionEffect::Write,
			'manage_ad_networks',
			InputFields::describe( array( 'text' => InputFields::text( 60000 ) ) ),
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
	 */
	public function run( array $input, ActionContext $context ): array {
		$before = $this->file->get_own_text();
		$this->file->save( $input['text'] );
		$context->record_change( RecordChange::create( 'ads_txt', 0, 'ads.txt', array( 'text' => $before ), array( 'text' => $this->file->get_own_text() ) ) );
		return $this->facts->describe();
	}
}
