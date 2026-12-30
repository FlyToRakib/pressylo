<?php
/**
 * Lists editions.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\EPaper;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Data\ListQuery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Without their pages.
 */
final class ListEpaperEditions extends Action {

	/**
	 * What is needed.
	 *
	 * @param EpaperEditions          $epaper   The work.
	 * @param EpaperEditionRepository $editions The editions.
	 * @param EpaperPageRepository    $pages    Their first pages.
	 */
	public function __construct(
		private readonly EpaperEditions $epaper,
		private readonly EpaperEditionRepository $editions,
		private readonly EpaperPageRepository $pages,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'epaper.list_epaper_editions',
			__( 'Show the e-paper', 'pressylo' ),
			__( 'Lists editions of the e-paper.', 'pressylo' ),
			ActionEffect::Read,
			'manage_epaper',
			InputFields::describe(
				ListQuery::get_schema_fields( array( 'status' => InputFields::choice( array( EpaperEditionRepository::DRAFT, EpaperEditionRepository::PUBLISHED ) ) ), array( '-edition_on' ) ),
				array()
			),
			InputFields::describe_page( array_diff_key( EpaperEditions::get_fields(), array( 'pages' => true ) ) )
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array {
		$page  = $this->editions->list( $context->scope, ListQuery::from_input( $input ) );
		$pages = $this->pages->find_first( array_column( $page->rows, 'id' ) );
		return $page->to_output( fn( array $row ): array => $this->epaper->describe_for_list( $row, $pages[ $row['id'] ]['first'] ?? null, $pages[ $row['id'] ]['count'] ?? 0 ) );
	}
}
