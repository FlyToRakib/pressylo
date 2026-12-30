<?php
/**
 * Action: list newsletters.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Newsletters;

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
 * With the number of readers.
 */
final class ListNewsletters extends Action {

	/**
	 * What is needed.
	 *
	 * @param Newsletters          $newsletters Their rules.
	 * @param SubscriberRepository $people      Who gets them.
	 * @param PublicPages          $pages       Addresses.
	 */
	public function __construct(
		private readonly Newsletters $newsletters,
		private readonly SubscriberRepository $people,
		private readonly PublicPages $pages,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'newsletters.list_newsletters',
			__( 'Show newsletters', 'pressylo' ),
			__( 'Lists all newsletters with their plan and number of subscribers.', 'pressylo' ),
			ActionEffect::Read,
			'manage_newsletters',
			InputFields::describe( array() ),
			InputFields::describe(
				array(
					'newsletters'       => InputFields::describe_list( Newsletters::get_fields() ),
					'page_url'          => array( 'type' => 'string' ),
					'unconfirmed_count' => array( 'type' => 'integer' ),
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
		return array(
			'newsletters'       => $this->newsletters->get_all(),
			'page_url'          => $this->pages->get_url( NewslettersPage::KEY ),
			'unconfirmed_count' => $this->people->count_by_status()[ SubscriberRepository::UNCONFIRMED ],
		);
	}
}
