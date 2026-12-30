<?php
/**
 * Action: download a file of a news tip.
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
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The log remembers who did it.
 */
final class GetNewsTipFile extends Action {

	/**
	 * What is needed.
	 *
	 * @param NewsTips $tips  Their rules.
	 * @param TipFiles $files Reads them.
	 */
	public function __construct(
		private readonly NewsTips $tips,
		private readonly TipFiles $files,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'news_tips.get_news_tip_file',
			__( 'Download a file of a news tip', 'pressylo' ),
			__( 'Gives a file that came with a news tip.', 'pressylo' ),
			ActionEffect::Read,
			'view_news_tips',
			InputFields::describe(
				array(
					'tip_id' => InputFields::id(),
					'number' => InputFields::id( 0 ),
				),
				array( 'tip_id' )
			),
			InputFields::describe(
				array(
					'name'    => array( 'type' => 'string' ),
					'content' => array( 'type' => 'string' ),
				)
			),
			audit_group: AuditGroup::Security,
			is_interactive_only: true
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
		$row   = $this->tips->find( $input['tip_id'] );
		$file  = $this->tips->read_files( $row )[ $input['number'] ] ?? throw ActionException::not_found();
		$bytes = $this->files->open( $file['file'] ) ?? throw ActionException::not_found();
		$context->record_change( RecordChange::viewed( 'news_tip', $row['id'], NewsTips::name( $row['id'] ) ) );
		return array(
			'name'    => $file['name'],
			'content' => base64_encode( $bytes ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- A file inside of JSON.
		);
	}
}
