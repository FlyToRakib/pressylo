<?php
/**
 * Action: change a photocard.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Photocards;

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
 * The article does not change. What is not sent stays as it is.
 */
final class UpdatePhotocard extends Action {

	/**
	 * What is needed.
	 *
	 * @param Photocards         $photocards Draws them.
	 * @param PhotocardTemplates $templates  Their templates.
	 */
	public function __construct(
		private readonly Photocards $photocards,
		private readonly PhotocardTemplates $templates,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'photocards.update_photocard',
			__( 'Change a photocard', 'pressylo' ),
			__( 'Changes template, words or photos of a card and draws it again. An empty text is filled from the article.', 'pressylo' ),
			ActionEffect::Write,
			'create_photocards',
			InputFields::describe(
				array(
					'photocard_id' => InputFields::id(),
					'version'      => InputFields::id(),
				) + InputFields::make_optional(
					array(
						'template_key' => InputFields::text( 60, 1 ),
						'fields'       => InputFields::describe( InputFields::make_optional( CardContents::get_fields() ), array() ),
					)
				),
				array( 'photocard_id', 'version' )
			),
			InputFields::describe( Photocards::get_fields() ),
			AuditGroup::Editorial
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When it does not exist.
	 */
	public function run( array $input, ActionContext $context ): array {
		$card    = $this->photocards->find( $input['photocard_id'], $context->actor );
		$changes = array_intersect_key(
			$input,
			array(
				'template_key' => true,
				'fields'       => true,
			)
		);
		if ( isset( $changes['template_key'] ) ) {
			$this->templates->find( $changes['template_key'] );
		}
		$new = $this->photocards->change( $card, $changes, $input['version'] );
		$context->record_change( RecordChange::create( 'photocard', $card['id'], get_the_title( $card['article_id'] ), array_intersect_key( $card, $changes ), array_intersect_key( $new, $changes ) ) );
		return $this->photocards->describe( $new );
	}
}
