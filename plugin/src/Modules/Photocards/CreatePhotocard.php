<?php
/**
 * Action: make photocards.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Photocards;

use Pressylo\Modules\Articles\Articles;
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
 * One card for each wanted size.
 */
final class CreatePhotocard extends Action {

	/**
	 * What is needed.
	 *
	 * @param Photocards         $photocards Draws them.
	 * @param PhotocardTemplates $templates  Their templates.
	 * @param CardContents       $contents   Knows which design suits.
	 * @param Articles           $articles   Who sees an article.
	 */
	public function __construct(
		private readonly Photocards $photocards,
		private readonly PhotocardTemplates $templates,
		private readonly CardContents $contents,
		private readonly Articles $articles,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'photocards.create_photocard',
			__( 'Make a photocard', 'pressylo' ),
			__( 'Makes a card of an article in one or more sizes. Empty fields are filled from the article. The file exists once the article is public.', 'pressylo' ),
			ActionEffect::Write,
			'create_photocards',
			InputFields::describe(
				array(
					'article_id'   => InputFields::id(),
					'template_key' => InputFields::text( 60 ),
					'sizes'        => array(
						'type'        => 'array',
						'items'       => InputFields::choice( array_column( CardSize::cases(), 'value' ) ),
						'minItems'    => 1,
						'uniqueItems' => true,
						'default'     => array( CardSize::Square->value ),
					),
					'fields'       => InputFields::describe( CardContents::get_fields(), array() ) + array( 'default' => array() ),
				),
				array( 'article_id' )
			),
			InputFields::describe( array( 'photocards' => InputFields::describe_list( Photocards::get_fields() ) ) ),
			AuditGroup::Editorial
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When the article does not exist.
	 */
	public function run( array $input, ActionContext $context ): array {
		list( $post ) = $this->articles->find( $input['article_id'], $context->actor );
		$key          = '' === $input['template_key'] ? $this->templates->choose( ...$this->contents->suggest_designs( $post->ID ) ) : $input['template_key'];
		$key          = '' === $key ? CardDesign::NoPhoto->value : $key;
		$this->templates->find( $key );
		$cards = array();
		foreach ( $input['sizes'] as $size ) {
			$card    = $this->photocards->add( $post->ID, $key, CardSize::from( $size ), $input['fields'], $context->actor->user_id );
			$cards[] = $this->photocards->describe( $card );
			$context->record_change( RecordChange::create( 'photocard', $card['id'], $post->post_title, array(), array( 'size' => $size ) ) );
			$context->raise_event(
				'photocard_created',
				array(
					'photocard_id' => $card['id'],
					'article_id'   => $post->ID,
					'size'         => $size,
				)
			);
		}
		return array( 'photocards' => $cards );
	}
}
