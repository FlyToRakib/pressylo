<?php
/**
 * Action: send a news tip.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\NewsTips;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Forms\PublicForms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Nothing about the sender is stored, except what they write.
 */
final class SubmitNewsTip extends Action {

	private const MOST_AN_HOUR = 5;

	/**
	 * What is needed.
	 *
	 * @param NewsTips    $tips  Their rules.
	 * @param PublicForms $forms Refuses programs.
	 */
	public function __construct(
		private readonly NewsTips $tips,
		private readonly PublicForms $forms,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'news_tips.submit_news_tip',
			__( 'Send a news tip', 'pressylo' ),
			__( 'A reader sends the newsroom a tip, with files and without a name if they like.', 'pressylo' ),
			ActionEffect::Write,
			'',
			InputFields::describe(
				array(
					'subject' => InputFields::text( 200, 1 ),
					'text'    => InputFields::text( 20000, 1 ),
					'contact' => InputFields::text( 300 ),
					'files'   => array(
						'type'     => 'array',
						'maxItems' => TipFiles::MOST_FILES,
						'default'  => array(),
						'items'    => InputFields::describe(
							array(
								'name'    => InputFields::text( 200, 1 ),
								'content' => InputFields::text( 12 * MB_IN_BYTES, 1 ),
							)
						),
					),
				) + PublicForms::get_fields(),
				array( 'subject', 'text', 'form_token' )
			),
			InputFields::describe( array( 'is_done' => InputFields::flag() ) ),
			AuditGroup::Editorial,
			is_audited: false,
			is_public: true,
			calls_per_minute: 10,
			most_bytes: 12 * MB_IN_BYTES
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When it cannot be sent.
	 */
	public function run( array $input, ActionContext $context ): array {
		$this->forms->check( NewsTipsPage::FORM, $input, $context->actor, self::MOST_AN_HOUR );
		$subject = sanitize_text_field( $input['subject'] );
		$text    = sanitize_textarea_field( $input['text'] );
		if ( '' === $subject || '' === $text ) {
			throw ActionException::invalid_input( array( '' === $subject ? 'subject' : 'text' => esc_html__( 'Please write a few words.', 'pressylo' ) ) );
		}
		$id = $this->tips->add( $subject, $text, sanitize_text_field( $input['contact'] ), TipFiles::read( $input['files'] ) );
		$context->raise_event( 'news_tip_received', array( 'tip_id' => $id ) );
		return array( 'is_done' => true );
	}
}
