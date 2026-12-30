<?php
/**
 * Step: make a photocard.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Photocards;

use Pressylo\Extension\AutomationStep;
use Pressylo\Modules\Automations\StepContext;
use Pressylo\Modules\Automations\StepSkipped;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Once for each article, template and size.
 */
final class CreatePhotocardStep extends AutomationStep {

	/**
	 * What is needed.
	 *
	 * @param PhotocardTemplates  $templates All templates.
	 * @param PhotocardRepository $cards What was made.
	 */
	public function __construct(
		private readonly PhotocardTemplates $templates,
		private readonly PhotocardRepository $cards,
	) {
	}

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'create_photocard';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Make a photocard', 'pressylo' );
	}

	/**
	 * What the maker must be allowed to do.
	 */
	public function get_permission(): string {
		return 'create_photocards';
	}

	/**
	 * It is about an article.
	 */
	public function needs_article(): bool {
		return true;
	}

	/**
	 * What a person fills in.
	 *
	 * @return array<string, array{label: string, kind: string, help?: string, choices?: list<array{value: string, label: string}>, is_required?: bool}>
	 */
	public function get_fields(): array {
		$templates = array(
			array(
				'value' => '',
				'label' => __( 'What fits the article', 'pressylo' ),
			),
		);
		foreach ( $this->templates->get_all() as $template ) {
			if ( $template['is_active'] && CardDesign::TopStories->value !== $template['design'] ) {
				$templates[] = array(
					'value' => $template['template_key'],
					'label' => $template['name'],
				);
			}
		}
		return array(
			'template' => array(
				'label'   => __( 'Template', 'pressylo' ),
				'kind'    => 'choice',
				'choices' => $templates,
			),
			'size'     => array(
				'label'       => __( 'Size', 'pressylo' ),
				'kind'        => 'choice',
				'choices'     => array_map(
					static fn( CardSize $size ): array => array(
						'value' => $size->value,
						'label' => $size->get_label(),
					),
					CardSize::cases()
				),
				'is_required' => true,
			),
		);
	}

	/**
	 * Does it.
	 *
	 * @param StepContext          $context  What has happened.
	 * @param array<string, mixed> $settings By name of the field.
	 * @return string One sentence about the result.
	 * @throws StepSkipped When there is nothing to do.
	 */
	public function run( StepContext $context, array $settings ): string {
		foreach ( $this->cards->find_for_article( $context->article_id ) as $card ) {
			if ( $card['size'] === $settings['size'] && in_array( $settings['template'], array( '', $card['template_key'] ), true ) ) {
				throw new StepSkipped( esc_html__( 'The article has this card already.', 'pressylo' ) );
			}
		}
		$context->run(
			'photocards.create_photocard',
			array(
				'article_id' => $context->article_id,
				'sizes'      => array( $settings['size'] ),
			) + ( '' === $settings['template'] ? array() : array( 'template_key' => $settings['template'] ) )
		);
		return __( 'The photocard was made.', 'pressylo' );
	}
}
