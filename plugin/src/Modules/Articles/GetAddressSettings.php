<?php
/**
 * Shows how addresses of articles look.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * With an example for each choice.
 */
final class GetAddressSettings extends Action {

	/**
	 * What is needed.
	 *
	 * @param SiteAddresses $addresses Addresses of articles.
	 * @param PageAddresses $pages     Addresses of the Newsroom and of the area for readers.
	 */
	public function __construct(
		private readonly SiteAddresses $addresses,
		private readonly PageAddresses $pages,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'articles.get_address_settings',
			__( 'Show the addresses', 'pressylo' ),
			__( 'Shows the form of the addresses of articles, with an example for each choice.', 'pressylo' ),
			ActionEffect::Read,
			'manage_settings',
			InputFields::describe( array() ),
			self::get_output_schema()
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- It is the same for everybody who may see it.
		return self::describe( $this->addresses, $this->pages );
	}

	/**
	 * Schema of the answer.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_output_schema(): array {
		$text = array( 'type' => 'string' );
		return InputFields::describe(
			array(
				'style'         => $text,
				'styles'        => InputFields::describe_list(
					array(
						'key'     => $text,
						'example' => $text,
					)
				),
				'article_count' => array( 'type' => 'integer' ),
				'pages'         => InputFields::describe_list(
					array(
						'key'        => $text,
						'base'       => $text,
						'url'        => $text,
						'conflict'   => $text,
						'suggestion' => $text,
					)
				),
			)
		);
	}

	/**
	 * The answer.
	 *
	 * @param SiteAddresses $addresses Addresses of articles.
	 * @param PageAddresses $pages     Addresses of the Newsroom and of the area for readers.
	 * @return array<string, mixed>
	 */
	public static function describe( SiteAddresses $addresses, PageAddresses $pages ): array {
		$post   = get_posts( array( 'numberposts' => 1 ) )[0] ?? null;
		$post   = $post instanceof WP_Post ? $post : null;
		$styles = array();
		foreach ( AddressStyle::cases() as $style ) {
			$styles[] = array(
				'key'     => $style->value,
				'example' => $addresses->write_example( $style, $post ),
			);
		}
		return array(
			'style'         => $addresses->get_style()->value,
			'styles'        => $styles,
			'article_count' => (int) ( wp_count_posts()->publish ?? 0 ),
			'pages'         => $pages->get_all(),
		);
	}
}
