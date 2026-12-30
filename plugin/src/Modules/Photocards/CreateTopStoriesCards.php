<?php
/**
 * Action: cards of the top stories.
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
 * One card lists them. If wanted, each one gets its own card too.
 */
final class CreateTopStoriesCards extends Action {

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
			'photocards.create_top_stories_cards',
			__( 'Make cards of the top stories', 'pressylo' ),
			__( 'Makes one card with two to five headlines. With "with_articles" each article gets a card of its own as well.', 'pressylo' ),
			ActionEffect::Write,
			'create_photocards',
			InputFields::describe(
				array(
					'article_ids'   => array( 'minItems' => 2 ) + InputFields::make_optional( array( InputFields::ids( 5 ) ) )[0],
					'headline'      => InputFields::text( 80 ),
					'size'          => array( 'default' => CardSize::Square->value ) + InputFields::choice( array_column( CardSize::cases(), 'value' ) ),
					'with_articles' => InputFields::flag(),
				),
				array( 'article_ids' )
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
	 * @throws ActionException When an article does not exist.
	 */
	public function run( array $input, ActionContext $context ): array {
		$size  = CardSize::from( $input['size'] );
		$user  = $context->actor->user_id;
		$cards = array();
		foreach ( $input['article_ids'] as $id ) {
			$this->articles->find( $id, $context->actor );
		}
		$key     = $this->templates->choose( CardDesign::TopStories );
		$cards[] = $this->photocards->add(
			0,
			'' === $key ? CardDesign::TopStories->value : $key,
			$size,
			array(
				'headline'    => $input['headline'],
				'article_ids' => $input['article_ids'],
			),
			$user
		);
		foreach ( $input['with_articles'] ? $input['article_ids'] : array() as $id ) {
			$key     = $this->templates->choose( ...$this->contents->suggest_designs( $id ) );
			$cards[] = $this->photocards->add( $id, '' === $key ? CardDesign::NoPhoto->value : $key, $size, array(), $user );
		}
		foreach ( $cards as $card ) {
			$context->record_change( RecordChange::create( 'photocard', $card['id'], $this->photocards->describe( $card )['headline'], array(), array( 'size' => $size->value ) ) );
		}
		return array( 'photocards' => array_map( $this->photocards->describe( ... ), $cards ) );
	}
}
