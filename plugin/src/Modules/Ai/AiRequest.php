<?php
/**
 * One question to an AI service.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The same for every service. Each one translates it into its own form.
 */
final readonly class AiRequest {

	/**
	 * What is asked.
	 *
	 * @param string                                                                                      $instructions     Rules for the model. Never text from outside.
	 * @param string                                                                                      $text             What it works on.
	 * @param array<string, mixed>|null                                                                   $schema           JSON Schema of the answer. Null for free text.
	 * @param list<array{mime_type: string, data: string}>                                                $files            Pictures, sound or PDF files, as base64.
	 * @param bool                                                                                        $is_difficult     Whether the strong model is needed.
	 * @param int                                                                                         $most_tokens      How long the answer may be.
	 * @param int                                                                                         $most_seconds     How long we wait.
	 * @param bool                                                                                        $may_search_web   Whether the service may look on the internet.
	 * @param list<AiTool>                                                                                $tools            What it may ask for.
	 * @param list<array{role: 'user'|'assistant', text: string}>                                         $turns            What was said before.
	 * @param list<array{answer: AiAnswer, results: list<array{id: string, name: string, text: string}>}> $exchanges What it asked for since then, and what it got.
	 */
	public function __construct(
		public string $instructions,
		public string $text,
		public ?array $schema = null,
		public array $files = array(),
		public bool $is_difficult = false,
		public int $most_tokens = 8000,
		public int $most_seconds = 60,
		public bool $may_search_web = false,
		public array $tools = array(),
		public array $turns = array(),
		public array $exchanges = array(),
	) {
	}
}
