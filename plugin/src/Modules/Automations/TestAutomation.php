<?php
/**
 * Action: try an automation.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Automations;

use Pressylo\Modules\Articles\Articles;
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
 * Nothing is sent.
 */
final class TestAutomation extends Action {

	/**
	 * What is needed.
	 *
	 * @param Automations      $automations Their rules.
	 * @param AutomationRunner $runner      Knows what would happen.
	 * @param Articles         $articles    Who sees an article.
	 */
	public function __construct(
		private readonly Automations $automations,
		private readonly AutomationRunner $runner,
		private readonly Articles $articles,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'automations.test_automation',
			__( 'Try an automation', 'pressylo' ),
			__( 'Shows what an automation would do with an article, without doing it.', 'pressylo' ),
			ActionEffect::Read,
			'manage_automations',
			InputFields::describe(
				array(
					'automation_id' => InputFields::id(),
					'article_id'    => InputFields::id( 0 ),
				),
				array( 'automation_id' )
			),
			InputFields::describe(
				array(
					'is_met' => InputFields::flag(),
					'steps'  => InputFields::describe_list(
						array(
							'label'    => array( 'type' => 'string' ),
							'problem'  => array( 'type' => 'string' ),
							'settings' => InputFields::describe_list(
								array(
									'label' => array( 'type' => 'string' ),
									'value' => array( 'type' => 'string' ),
								)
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
	 * @throws ActionException When one of them does not exist.
	 */
	public function run( array $input, ActionContext $context ): array {
		$article_id = $input['article_id'] ?? 0;
		if ( $article_id ) {
			$this->articles->find( $article_id, $context->actor );
		}
		return $this->runner->test( $this->automations->find( $input['automation_id'] ), $article_id );
	}
}
