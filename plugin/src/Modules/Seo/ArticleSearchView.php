<?php
/**
 * How an article stands with search engines.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

use Pressylo\Platform\Actions\InputFields;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For the editor.
 */
final class ArticleSearchView {

	/**
	 * What is needed.
	 *
	 * @param PageDescriber $pages  Automatic values.
	 * @param SearchChecks  $checks The questions.
	 */
	public function __construct(
		private readonly PageDescriber $pages,
		private readonly SearchChecks $checks,
	) {
	}

	/**
	 * Schema of describe().
	 *
	 * @return array<string, mixed>
	 */
	public static function get_schema(): array {
		$text = array( 'type' => 'string' );
		return InputFields::describe(
			array(
				'title'       => $text,
				'description' => $text,
				'url'         => $text,
				'image_url'   => $text,
				'version'     => array( 'type' => 'integer' ),
				'problems'    => InputFields::describe_list(
					array(
						'key'         => $text,
						'label'       => $text,
						'text'        => $text,
						'repaired_by' => $text,
					)
				),
			)
		);
	}

	/**
	 * What the editor shows.
	 *
	 * @param WP_Post $post    The article.
	 * @param int     $version Its version.
	 * @return array<string, mixed>
	 */
	public function describe( WP_Post $post, int $version ): array {
		$view = $this->pages->preview( $post );
		return array(
			'title'       => $view['title'],
			'description' => $view['description'],
			'url'         => $view['url'],
			'image_url'   => (string) wp_get_attachment_image_url( $view['image_id'], ShareImages::WIDE ),
			'version'     => $version,
			'problems'    => $this->checks->find_problems( $post ),
		);
	}
}
