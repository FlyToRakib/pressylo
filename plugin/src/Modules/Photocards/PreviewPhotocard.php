<?php
/**
 * Action: preview of a photocard.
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

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The same drawing at half size. Nothing is saved.
 */
final class PreviewPhotocard extends Action {

	/**
	 * What is needed.
	 *
	 * @param PhotocardTemplates $templates Their templates.
	 * @param CardContents       $contents  Fills the card.
	 * @param CardPainter        $painter   Draws it.
	 * @param Articles           $articles  Who sees an article.
	 */
	public function __construct(
		private readonly PhotocardTemplates $templates,
		private readonly CardContents $contents,
		private readonly CardPainter $painter,
		private readonly Articles $articles,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'photocards.preview_photocard',
			__( 'Look at a photocard first', 'pressylo' ),
			__( 'Draws a card without saving it. Returns the picture as text (data URL), or the problem.', 'pressylo' ),
			ActionEffect::Read,
			'create_photocards',
			InputFields::describe(
				array(
					'article_id'   => array( 'default' => 0 ) + InputFields::id( 0 ),
					'template_key' => array( 'default' => CardDesign::Standard->value ) + InputFields::text( 60, 1 ),
					'size'         => array( 'default' => CardSize::Square->value ) + InputFields::choice( array_column( CardSize::cases(), 'value' ) ),
					'fields'       => InputFields::describe( CardContents::get_fields(), array() ) + array( 'default' => array() ),
					'settings'     => InputFields::describe( InputFields::make_optional( PhotocardTemplates::get_setting_fields() ), array() ) + array( 'default' => array() ),
				),
				array()
			),
			InputFields::describe(
				array(
					'image'   => array( 'type' => 'string' ),
					'problem' => array( 'type' => 'string' ),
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
	 * @throws ActionException When the article does not exist.
	 */
	public function run( array $input, ActionContext $context ): array {
		if ( $input['article_id'] ) {
			$this->articles->find( $input['article_id'], $context->actor );
		}
		$template = $this->templates->find( $input['template_key'] );
		$design   = CardDesign::from( $template['design'] );
		try {
			$file = $this->painter->draw( $design, CardSize::from( $input['size'] ), $this->templates->get_look( $input['settings'] + $template['settings'] ), $this->contents->read( $input['article_id'], $design, $input['fields'] ), 0.5 );
		} catch ( CardException $problem ) {
			return array(
				'image'   => '',
				'problem' => CardException::describe( $problem->problem ),
			);
		}
		return array(
			'image'   => 'data:image/' . ( 'png' === $file['type'] ? 'png' : 'jpeg' ) . ';base64,' . base64_encode( $file['bytes'] ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Browsers read pictures in this form.
			'problem' => '',
		);
	}
}
