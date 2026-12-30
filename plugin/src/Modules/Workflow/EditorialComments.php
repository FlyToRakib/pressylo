<?php
/**
 * Comments of an article for the app.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Workflow;

use Pressylo\Platform\Accounts\StaffAccounts;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A talk is a comment with its answers.
 */
final class EditorialComments {

	/**
	 * What is needed.
	 *
	 * @param EditorialCommentRepository $comments All comments.
	 */
	public function __construct( private readonly EditorialCommentRepository $comments ) {
	}

	/**
	 * Schema of list().
	 *
	 * @return array<string, mixed>
	 */
	public static function get_schema(): array {
		$text   = array( 'type' => 'string' );
		$number = array( 'type' => 'integer' );
		return InputFields::describe(
			array(
				'items' => InputFields::describe_list(
					array(
						'id'               => $number,
						'parent_id'        => $number,
						'user_id'          => $number,
						'user_name'        => $text,
						'quote'            => $text,
						'body'             => $text,
						'mentioned_names'  => array(
							'type'  => 'array',
							'items' => $text,
						),
						'created_at'       => $text,
						'is_resolved'      => array( 'type' => 'boolean' ),
						'resolved_by_name' => $text,
						'version'          => $number,
					)
				),
			)
		);
	}

	/**
	 * All comments of an article.
	 *
	 * @param int $article_id The article.
	 * @return array{items: list<array<string, mixed>>}
	 */
	public function list( int $article_id ): array {
		$rows = $this->comments->get_for( $article_id );
		cache_users( array_values( array_unique( array_filter( array( ...array_column( $rows, 'created_by' ), ...array_column( $rows, 'resolved_by' ), ...array_merge( array(), ...array_column( $rows, 'mentioned_ids' ) ) ) ) ) ) );
		return array(
			'items' => array_map(
				static fn( array $row ): array => array(
					'id'               => $row['id'],
					'parent_id'        => $row['parent_id'],
					'user_id'          => $row['created_by'],
					'user_name'        => StaffAccounts::get_name( $row['created_by'] ),
					'quote'            => $row['quote'],
					'body'             => $row['body'],
					'mentioned_names'  => array_values( array_filter( array_map( StaffAccounts::get_name( ... ), $row['mentioned_ids'] ) ) ),
					'created_at'       => $row['created_at'],
					'is_resolved'      => null !== $row['resolved_at'],
					'resolved_by_name' => StaffAccounts::get_name( $row['resolved_by'] ),
					'version'          => $row['lock_version'],
				),
				$rows
			),
		);
	}
}
