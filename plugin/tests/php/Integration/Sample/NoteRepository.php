<?php
/**
 * Notes.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Sample;

use Pressylo\Platform\Data\Repository;

/**
 * Table of the sample module.
 */
final class NoteRepository extends Repository {

	protected function get_table_name(): string {
		return 'sample_notes';
	}

	protected function get_columns(): array {
		return array(
			'id'           => 'int',
			'section_id'   => 'int',
			'title'        => 'text',
			'created_at'   => 'text',
			'created_by'   => 'int',
			'updated_at'   => 'text',
			'lock_version' => 'int',
		);
	}

	protected function get_filters(): array {
		return array( 'section_id' => 'section_id' );
	}

	protected function get_sorts(): array {
		return array(
			'id'    => 'id',
			'title' => 'title',
		);
	}

	protected function get_scope_columns(): array {
		return array( 'section' => 'section_id' );
	}
}
