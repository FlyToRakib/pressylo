<?php
/**
 * Action: list photocards.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Photocards;

use Pressylo\Modules\Articles\ArticleAccess;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Data\ListQuery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The newest first.
 */
final class ListPhotocards extends Action {

	/**
	 * What is needed.
	 *
	 * @param Photocards          $photocards Describes them.
	 * @param PhotocardRepository $cards      The cards.
	 * @param ArticleAccess       $access     Who sees which article.
	 */
	public function __construct(
		private readonly Photocards $photocards,
		private readonly PhotocardRepository $cards,
		private readonly ArticleAccess $access,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'photocards.list_photocards',
			__( 'Show photocards', 'pressylo' ),
			__( 'Lists photocards with their files, also those of one article.', 'pressylo' ),
			ActionEffect::Read,
			'create_photocards',
			InputFields::describe(
				array_diff_key(
					ListQuery::get_schema_fields(
						array(
							'article_id'   => InputFields::id(),
							'status'       => InputFields::choice( array_column( CardStatus::cases(), 'value' ) ),
							'size'         => InputFields::choice( array_column( CardSize::cases(), 'value' ) ),
							'template_key' => array(
								'type'      => 'string',
								'maxLength' => 60,
							),
						),
						array( '-id' )
					),
					array( 'fields' => true )
				),
				array()
			),
			InputFields::describe_page( Photocards::get_fields() )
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
		$page = $this->cards->list( $this->access->get_visible_scope( $context->actor ), ListQuery::from_input( $input ) );
		_prime_post_caches( array_values( array_filter( array_column( $page->rows, 'article_id' ) ) ), true, false );
		return $page->to_output( $this->photocards->describe( ... ) );
	}
}
