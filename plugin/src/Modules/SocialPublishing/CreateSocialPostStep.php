<?php
/**
 * Step: post an article in a social network.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\SocialPublishing;

use Pressylo\Extension\AutomationStep;
use Pressylo\Modules\Automations\StepContext;
use Pressylo\Modules\Automations\StepSkipped;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The account decides about text and picture, if the automation does not.
 */
final class CreateSocialPostStep extends AutomationStep {

	/**
	 * What is needed.
	 *
	 * @param SocialAccounts       $accounts Our accounts.
	 * @param SocialPostRepository $posts What was posted.
	 */
	public function __construct(
		private readonly SocialAccounts $accounts,
		private readonly SocialPostRepository $posts,
	) {
	}

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'create_social_post';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Post it in a social network', 'pressylo' );
	}

	/**
	 * What the maker must be allowed to do.
	 */
	public function get_permission(): string {
		return 'publish_social';
	}

	/**
	 * It is about an article.
	 */
	public function needs_article(): bool {
		return true;
	}

	/**
	 * Readers see it.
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
		$choices = array();
		foreach ( $this->accounts->get_all() as $id => $account ) {
			$choices[] = array(
				'value' => (string) $id,
				'label' => $this->accounts->get_network( $account )->get_label() . ', ' . $account['name'],
			);
		}
		return array(
			'account' => array(
				'label'       => __( 'Account', 'pressylo' ),
				'kind'        => 'choice',
				'choices'     => $choices,
				'is_required' => true,
			),
			'text'    => array(
				'label' => __( 'Text', 'pressylo' ),
				'kind'  => 'long_text',
				'help'  => __( '{headline} and {url} are filled in. Empty takes the text of the account.', 'pressylo' ),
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
		$old = array_column( $this->posts->find_for_article( $context->article_id ), null, 'account_id' )[ (int) $settings['account'] ] ?? null;
		if ( $old && ! in_array( $old['status'], array( SocialPostStatus::Failed->value, SocialPostStatus::Canceled->value ), true ) ) {
			throw new StepSkipped( esc_html__( 'It is posted or planned there already.', 'pressylo' ) );
		}
		$context->run(
			'social_publishing.publish_social_post',
			array(
				'article_id' => $context->article_id,
				'account_id' => (int) $settings['account'],
				'text'       => $settings['text'],
			)
		);
		return __( 'It is being posted.', 'pressylo' );
	}
}
