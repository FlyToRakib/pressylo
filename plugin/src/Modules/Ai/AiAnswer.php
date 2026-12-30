<?php
/**
 * What an AI service has answered.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Also a useless answer costs money, so it is an answer and not an error.
 */
final readonly class AiAnswer {

	public const CUT       = 'cut';
	public const REFUSED   = 'refused';
	public const MALFORMED = 'malformed';

	/**
	 * The answer.
	 *
	 * @param string                                                             $model         The model that answered.
	 * @param string                                                             $text          Its words.
	 * @param int                                                                $input_tokens  Size of the question.
	 * @param int                                                                $output_tokens Size of the answer.
	 * @param string                                                             $problem       One of the constants, or empty.
	 * @param array<string, mixed>|null                                          $data          The answer in the form that was asked for.
	 * @param list<array{id: string, name: string, input: array<string, mixed>}> $calls      What it wants to have done.
	 * @param array<int|string, mixed>                                           $raw           As it came, to show it to the same service again.
	 * @param int                                                                $search_count  How often it has searched the internet.
	 */
	public function __construct(
		public string $model,
		public string $text,
		public int $input_tokens,
		public int $output_tokens,
		public string $problem = '',
		public ?array $data = null,
		public array $calls = array(),
		public array $raw = array(),
		public int $search_count = 0,
	) {
	}

	/**
	 * Reads the values of a text in JSON.
	 *
	 * @param string $text As the model wrote it.
	 * @return array<string, mixed>|null
	 */
	public static function read_json( string $text ): ?array {
		// Smaller models like to put a frame around it.
		$text   = (string) preg_replace( '/^\s*```(?:json)?\s*|\s*```\s*$/i', '', $text );
		$values = json_decode( $text, true );
		return is_array( $values ) ? $values : null;
	}
}
