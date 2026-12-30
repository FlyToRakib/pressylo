<?php
/**
 * A service that only pretends to be AI, for the tests of screens. Goes into
 * "mu-plugins". No request leaves the computer.
 *
 * @package Pressylo
 */

use Pressylo\Extension\AiProvider;
use Pressylo\Modules\Ai\AiAnswer;
use Pressylo\Modules\Ai\AiRequest;

add_action(
	'pressylo_register_ai_providers',
	static function ( $registry, $client ): void {
		$registry->add(
			new class( $client ) extends AiProvider {

				/**
				 * Answers by the name of the field. Everything else is made up from its kind.
				 */
				private const ANSWERS = array(
					'headline'           => 'The ferry gets a rival: buses cross from Friday',
					'standfirst'         => 'After three years of work the first buses cross the river. For many people the way to work is now half an hour shorter.',
					'headlines'          => array( 'First buses cross the new bridge', 'Three years of work: the bridge is open', 'Half an hour less on the way to work' ),
					'summary'            => 'The new bridge opens on Friday. Buses cross first, cars follow in May.',
					'key_points'         => array( 'The bridge opens on Friday.', 'Cars may cross from May.' ),
					'search_title'       => 'New bridge opens on Friday: what changes',
					'search_description' => 'The new bridge over the river opens on Friday. Which buses cross first, what happens to the ferry, and when cars may follow.',
					'slug'               => 'new-bridge-opens',
					'front_headline'     => 'New bridge opens',
					'social_headline'    => 'The new bridge is open. This changes on your way to work',
					'push_text'          => 'The new bridge opens on Friday.',
					'facebook'           => 'Three years of work, and on Friday the first buses cross the river.',
					'x'                  => 'The new bridge opens on Friday. Buses first, cars in May.',
					'newsletter'         => 'The new bridge opens on Friday. We tell you which buses cross first.',
					'ad_mode'            => 'all',
					'sensitive_reason'   => '',
					'photo_words'        => 'bridge river',
					'new_topics'         => array( 'Bridges' ),
					'facts'              => array(
						array(
							'text'   => 'The bridge opens on Friday. The work took three years.',
							'source' => 1,
						),
					),
					'found_sources'      => array(),
					'alt_text'           => 'A river with a bridge in the evening light.',
					'parts'              => array(
						array(
							'kind' => 'paragraph',
							'text' => 'The new bridge over the river opens on Friday. The first bus leaves at six in the morning. The mayor and the workers are on board.',
						),
						array(
							'kind' => 'heading',
							'text' => 'What it changes',
						),
						array(
							'kind' => 'paragraph',
							'text' => 'The work took three years. Until now people had to take the ferry, which often waited for the fog. The bridge has cost 90 million dollars.',
						),
						array(
							'kind' => 'paragraph',
							'text' => 'Cars may cross from May. Until then only buses, bicycles and people on foot use it. The ferry goes on until the end of the year.',
						),
					),
					'claims'             => array(
						array(
							'text'   => 'The bridge has cost 90 million dollars.',
							'reason' => 'No source names this sum.',
						),
					),
				);

				public function get_key(): string {
					return 'pretend';
				}

				public function get_label(): string {
					return 'Pretend AI';
				}

				public function get_fields(): array {
					return array(
						'key' => array(
							'label'     => 'API key',
							'help'      => 'Any word.',
							'is_secret' => true,
						),
					) + self::get_model_fields();
				}

				public function get_models(): array {
					return array(
						'quick'  => 'pretend-quick',
						'strong' => 'pretend-strong',
					);
				}

				public function get_prices(): array {
					return array( 'pretend' => array( 2.0, 10.0 ) );
				}

				public function can_search_web(): bool {
					return true;
				}

				public function can_transcribe(): bool {
					return true;
				}

				public function ask( AiRequest $request, string $model, array $keys ): AiAnswer {
					if ( $request->tools ) {
						return $this->talk( $request, $model );
					}
					$data = array();
					foreach ( $request->schema['properties'] ?? array() as $name => $field ) {
						if ( 'comments' === $name ) {
							preg_match_all( '/\d+/', $request->text, $numbers );
							$data[ $name ] = array_map(
								static fn( string $number ): array => array(
									'comment_id' => (int) $number,
									'advice'     => $number % 2 ? 'publish' : 'look',
									'reason'     => 'Friendly and about the article.',
								),
								$numbers[0]
							);
							continue;
						}
						$kind          = ( (array) ( $field['type'] ?? 'string' ) )[0];
						$data[ $name ] = self::ANSWERS[ $name ] ?? match ( $kind ) {
							'array'   => array(),
							'integer', 'number' => 0,
							'boolean' => false,
							'object'  => array(),
							default   => 'The first bus of the day crosses the new bridge.',
						};
					}
					return new AiAnswer( $model, (string) wp_json_encode( $data ), 4200, 900, data: $data );
				}

				public function transcribe( array $file, string $model, array $keys ): AiAnswer {
					return new AiAnswer( $model, 'Good morning. This is the news of today.', 100, 100 );
				}

				private function talk( AiRequest $request, string $model ): AiAnswer {
					if ( ! $request->exchanges && str_contains( $request->text, 'topic' ) ) {
						$call = array(
							'id'    => 'call-1',
							'name'  => 'prepare_change',
							'input' => array(
								'action' => 'taxonomy.create_topic',
								'input'  => '{"name":"River bridge"}',
								'reason' => 'Three articles are about the bridge, and no topic fits them.',
							),
						);
						return new AiAnswer( $model, '', 3000, 100, calls: array( $call ) );
					}
					$text = $request->exchanges ? 'I have prepared the topic. It waits for your yes.' : "Two articles are late today:\n\n- New bridge over the river\n- Prices on the market";
					return new AiAnswer( $model, $text, 3000, 100 );
				}

				protected function prepare( AiRequest $request, string $model, array $keys ): array {
					return array(
						'url'     => '',
						'headers' => array(),
						'body'    => array(),
					);
				}

				protected function read( array $body, string $model ): AiAnswer {
					return new AiAnswer( $model, '', 0, 0 );
				}
			}
		);
	},
	10,
	2
);
