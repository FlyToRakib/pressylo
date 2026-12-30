<?php
/**
 * Step of an automation: send an article as a newsletter.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Newsletters;

use Pressylo\Extension\AutomationStep;
use Pressylo\Modules\Automations\StepContext;
use Pressylo\Modules\Automations\StepSkipped;
use Pressylo\Modules\Readers\Readers;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For example breaking news to those who want them at once.
 */
final class SendNewsletterStep extends AutomationStep {

	/**
	 * What is needed.
	 *
	 * @param NewsletterRepository $newsletters What there is.
	 * @param NewsletterIssues     $issues      Makes the issue.
	 * @param SubscriberRepository $people      Who gets it.
	 */
	public function __construct(
		private readonly NewsletterRepository $newsletters,
		private readonly NewsletterIssues $issues,
		private readonly SubscriberRepository $people,
	) {
	}

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'send_newsletter';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Send as a newsletter', 'pressylo' );
	}

	/**
	 * What the maker must be allowed to do.
	 */
	public function get_permission(): string {
		return 'send_newsletters';
	}

	/**
	 * It is about an article.
	 */
	public function needs_article(): bool {
		return true;
	}

	/**
	 * Readers see the result.
	 */
	public function is_public(): bool {
		return true;
	}

	/**
	 * What a person fills in.
	 *
	 * @return array<string, array{label: string, kind: string, help?: string, choices?: list<array{value: string, label: string}>, is_required?: bool}>
	 */
	public function get_fields(): array {
		return array(
			'newsletter' => array(
				'label'       => __( 'Newsletter', 'pressylo' ),
				'kind'        => 'choice',
				'choices'     => array_map(
					static fn( array $newsletter ): array => array(
						'value' => (string) $newsletter['id'],
						'label' => $newsletter['name'],
					),
					$this->newsletters->find_all( true )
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
		$id = (int) $settings['newsletter'];
		if ( ! ( $this->people->count_by_newsletter()[ $id ] ?? 0 ) ) {
			throw new StepSkipped( esc_html__( 'Nobody gets this newsletter yet.', 'pressylo' ) );
		}
		$issue = $this->issues->create( $this->issues->find_newsletter( $id ), '', '', array( $context->article_id ), 0 );
		$this->issues->plan( $issue );
		return __( 'The newsletter is on its way.', 'pressylo' );
	}
}
