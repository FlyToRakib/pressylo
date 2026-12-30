<?php
/**
 * Looks at imported texts of AI before they go online.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What cannot be checked is not published without a person.
 */
final class ImportedTextCheck {

	/**
	 * What is needed.
	 *
	 * @param AiCalls        $calls        Asks the service.
	 * @param AiInstructions $instructions Rules of the house.
	 */
	public function __construct(
		private readonly AiCalls $calls,
		private readonly AiInstructions $instructions,
	) {
	}

	/**
	 * Answers the question of the import.
	 *
	 * @param mixed  $problem What others have said.
	 * @param string $text    Plain text.
	 * @return mixed
	 */
	public function check( mixed $problem, string $text ): mixed {
		if ( is_string( $problem ) || ! $this->calls->is_on( AiTask::ClaimCheck, true ) ) {
			return $problem;
		}
		try {
			$data = $this->calls->ask(
				AiTask::ClaimCheck,
				new AiRequest(
					$this->instructions->write( 'You decide whether a text of a machine may be published before a person has read it. You are strict.', false ),
					AiInstructions::mark( 'article', mb_substr( $text, 0, 60_000 ) ) . "\n\nA person must read it first when it is about death, crime, courts, accusations against somebody, elections, war, health advice or money advice, or when it contradicts itself, has empty places such as [name], or speaks about itself as an AI.",
					InputFields::describe(
						array(
							'needs_person' => InputFields::flag(),
							'reason'       => array( 'type' => 'string' ),
						)
					)
				),
				0,
				true
			)->data;
		} catch ( ActionException ) {
			return __( 'AI could not check this text. A person must read it.', 'pressylo' );
		}
		return empty( $data['needs_person'] ) ? '' : AiText::shorten( $data['reason'], 300 );
	}
}
