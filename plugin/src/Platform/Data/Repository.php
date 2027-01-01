<?php
/**
 * Base of every repository.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Data;

use InvalidArgumentException;
use Pressylo\Platform\Access\AccessScope;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * All queries of one table. Reading always needs a scope, so a list can never
 * show more than the person may see.
 */
abstract class Repository {

	/**
	 * The database.
	 *
	 * @param Database $database The database.
	 */
	public function __construct( protected readonly Database $database ) {
	}

	/**
	 * Name of the table, without prefix.
	 */
	abstract protected function get_table_name(): string;

	/**
	 * Every column with its type: int, float, bool, text or json.
	 *
	 * @return array<string, string>
	 */
	abstract protected function get_columns(): array;

	/**
	 * Columns that a list can filter by, by the name of the filter. Each one
	 * needs an index.
	 *
	 * @return array<string, string>
	 */
	protected function get_filters(): array {
		return array();
	}

	/**
	 * Filters that look for the beginning of a text, and their column. The
	 * column needs an index.
	 *
	 * @return array<string, string>
	 */
	protected function get_text_filters(): array {
		return array();
	}

	/**
	 * Columns that a list can be sorted by, by the name of the order. Each one
	 * needs an index.
	 *
	 * @return array<string, string>
	 */
	protected function get_sorts(): array {
		return array( 'id' => 'id' );
	}

	/**
	 * Orders whose column can be NULL. MySQL puts these rows before all others.
	 *
	 * @return list<string>
	 */
	protected function get_empty_sorts(): array {
		return array();
	}

	/**
	 * Columns that limit what a person sees, by the type of the scope.
	 *
	 * @return array<string, string>
	 */
	protected function get_scope_columns(): array {
		return array();
	}

	/**
	 * One record.
	 *
	 * @param int         $id    Its id.
	 * @param AccessScope $scope What the person may see.
	 * @return array<string, mixed>|null Null also when the person may not see it.
	 */
	public function find( int $id, AccessScope $scope ): ?array {
		return $this->find_many( array( $id ), $scope )[ $id ] ?? null;
	}

	/**
	 * Several records in one query.
	 *
	 * @param int[]       $ids   Their ids.
	 * @param AccessScope $scope What the person may see.
	 * @return array<int, array<string, mixed>> By id.
	 */
	public function find_many( array $ids, AccessScope $scope ): array {
		$ids = array_values( array_unique( $ids ) );
		if ( ! $ids ) {
			return array();
		}
		$conditions = array( 'id IN (' . Database::list_placeholders( count( $ids ) ) . ')' );
		$values     = $ids;
		$this->add_scope( $scope, $conditions, $values );
		$rows = $this->database->select_rows( 'SELECT * FROM %i WHERE ' . implode( ' AND ', $conditions ), array( $this->get_full_table_name(), ...$values ) );
		return array_column( array_map( $this->convert_row( ... ), $rows ), null, 'id' );
	}

	/**
	 * One page of a list.
	 *
	 * @param AccessScope $scope What the person may see.
	 * @param ListQuery   $query Filters, order and position.
	 * @throws InvalidArgumentException When the order does not exist or the cursor is wrong.
	 */
	public function list( AccessScope $scope, ListQuery $query ): ListPage {
		$sort_column = $this->get_sorts()[ $query->sort ] ?? throw new InvalidArgumentException( 'sort' );
		$conditions  = array();
		$values      = array();
		$this->add_scope( $scope, $conditions, $values );
		$this->add_filters( $query->filters, $conditions, $values );

		$position = $query->read_cursor();
		$is_after = $query->is_descending ? '<' : '>';
		if ( $position && 'id' === $sort_column ) {
			$conditions[] = "id {$is_after} %d";
			$values[]     = $position[1];
		} elseif ( $position && '' === $position[0] && in_array( $query->sort, $this->get_empty_sorts(), true ) ) {
			$conditions[] = $query->is_descending ? '%i IS NULL AND id < %d' : '( %i IS NOT NULL OR id > %d )';
			array_push( $values, $sort_column, $position[1] );
		} elseif ( $position ) {
			$condition = "%i {$is_after}= %s AND ( %i {$is_after} %s OR id {$is_after} %d )";
			array_push( $values, $sort_column, $position[0], $sort_column, $position[0], $position[1] );
			if ( $query->is_descending && in_array( $query->sort, $this->get_empty_sorts(), true ) ) {
				$condition = "( ( {$condition} ) OR %i IS NULL )";
				$values[]  = $sort_column;
			}
			$conditions[] = $condition;
		}
		$direction = $query->is_descending ? 'DESC' : 'ASC';
		$limit     = min( max( 1, $query->limit ), ListQuery::MOST_ROWS );
		$where     = $conditions ? ' WHERE ' . implode( ' AND ', $conditions ) : '';
		$order     = 'id' === $sort_column ? "id {$direction}" : "%i {$direction}, id {$direction}";
		if ( 'id' !== $sort_column ) {
			$values[] = $sort_column;
		}
		// One more row tells whether there is a next page, without counting all.
		$rows = $this->database->select_rows( "SELECT * FROM %i{$where} ORDER BY {$order} LIMIT %d", array( $this->get_full_table_name(), ...$values, $limit + 1 ) );
		$more = count( $rows ) > $limit;
		$rows = array_slice( $rows, 0, $limit );
		$last = end( $rows );
		return new ListPage(
			array_map( $this->convert_row( ... ), $rows ),
			$more && $last ? ListQuery::create_cursor( (string) $last[ $sort_column ], (int) $last['id'] ) : null,
			$query->fields
		);
	}

	/**
	 * How many records match. Slow for very large tables, so only when a
	 * screen needs it.
	 *
	 * @param AccessScope          $scope   What the person may see.
	 * @param array<string, mixed> $filters Value or list of values by filter.
	 */
	public function count( AccessScope $scope, array $filters = array() ): int {
		$conditions = array();
		$values     = array();
		$this->add_scope( $scope, $conditions, $values );
		$this->add_filters( $filters, $conditions, $values );
		$where = $conditions ? ' WHERE ' . implode( ' AND ', $conditions ) : '';
		return (int) $this->database->select_value( "SELECT COUNT(*) FROM %i{$where}", array( $this->get_full_table_name(), ...$values ) );
	}

	/**
	 * Adds a record.
	 *
	 * @param array<string, mixed> $record  Values by column.
	 * @param int                  $user_id Who adds it.
	 * @return int Its id.
	 */
	public function insert( array $record, int $user_id = 0 ): int {
		$columns = $this->get_columns();
		$now     = gmdate( 'Y-m-d H:i:s' );
		$record += array_intersect_key(
			array(
				'created_at'   => $now,
				'created_by'   => $user_id,
				'updated_at'   => $now,
				'lock_version' => 1,
			),
			$columns
		);
		return $this->database->insert( $this->get_table_name(), $this->convert_values( $record ) );
	}

	/**
	 * Changes a record, if nobody else did in the meantime.
	 *
	 * @param int                  $id           Its id.
	 * @param array<string, mixed> $changes      New values by column.
	 * @param int                  $lock_version Version that the person has seen.
	 * @throws EditConflictException When the record is newer or gone.
	 */
	public function update( int $id, array $changes, int $lock_version ): void {
		$changes['updated_at']   = gmdate( 'Y-m-d H:i:s' );
		$changes['lock_version'] = $lock_version + 1;
		$changed_rows            = $this->database->update( $this->get_table_name(), $this->convert_values( $changes ), 'id = %d AND lock_version = %d', array( $id, $lock_version ) );
		if ( 1 !== $changed_rows ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Values of the record, encoded by REST.
			throw new EditConflictException( $this->find( $id, AccessScope::everything() ) ?? array() );
		}
	}

	/**
	 * Puts a record into the trash. The table needs the column "deleted_at".
	 *
	 * @param int $id           Its id.
	 * @param int $lock_version Version that the person has seen.
	 */
	public function move_to_trash( int $id, int $lock_version ): void {
		$this->update( $id, array( 'deleted_at' => gmdate( 'Y-m-d H:i:s' ) ), $lock_version );
	}

	/**
	 * A record in the trash.
	 *
	 * @param int $id Its id.
	 * @return array<string, mixed>|null
	 */
	public function find_deleted( int $id ): ?array {
		$row = $this->database->select_row( 'SELECT * FROM %i WHERE id = %d AND deleted_at IS NOT NULL', array( $this->get_full_table_name(), $id ) );
		return $row ? $this->convert_row( $row ) : null;
	}

	/**
	 * Takes a record out of the trash.
	 *
	 * @param array<string, mixed> $record From find_deleted().
	 */
	public function restore_from_trash( array $record ): void {
		$this->update( $record['id'], array( 'deleted_at' => null ), $record['lock_version'] );
	}

	/**
	 * Removes a record from the trash and from the database.
	 *
	 * @param int $id Its id.
	 */
	public function delete_forever( int $id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE id = %d AND deleted_at IS NOT NULL', array( $this->get_full_table_name(), $id ) );
	}

	/**
	 * Full name of the table.
	 */
	protected function get_full_table_name(): string {
		return $this->database->get_table( $this->get_table_name() );
	}

	/**
	 * A row of the database with real types.
	 *
	 * @param array<string, string|null> $row Text values.
	 * @return array<string, mixed>
	 */
	protected function convert_row( array $row ): array {
		$columns = $this->get_columns();
		$record  = array();
		foreach ( $row as $column => $value ) {
			$record[ $column ] = null === $value ? null : match ( $columns[ $column ] ?? 'text' ) {
				'int'   => (int) $value,
				'float' => (float) $value,
				'bool'  => '1' === $value,
				'json'  => json_decode( $value, true ),
				default => $value,
			};
		}
		return $record;
	}

	/**
	 * Values as the database stores them. Unknown columns are refused.
	 *
	 * @param array<string, mixed> $record Values by column.
	 * @return array<string, int|float|string|null>
	 * @throws InvalidArgumentException When a column does not exist.
	 */
	protected function convert_values( array $record ): array {
		$columns = $this->get_columns();
		$values  = array();
		foreach ( $record as $column => $value ) {
			$type              = $columns[ $column ] ?? throw new InvalidArgumentException( esc_html( "There is no column \"{$column}\"." ) );
			$values[ $column ] = null === $value ? null : match ( $type ) {
				'int', 'bool' => (int) $value,
				'float'       => (float) $value,
				'json'        => (string) wp_json_encode( $value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ),
				default       => (string) $value,
			};
		}
		return $values;
	}

	/**
	 * Limits a query to what the person may see. A limit that this table does
	 * not know gives nothing.
	 *
	 * @param AccessScope $scope      What the person may see.
	 * @param string[]    $conditions Conditions so far.
	 * @param list<mixed> $values     Values so far.
	 */
	protected function add_scope( AccessScope $scope, array &$conditions, array &$values ): void {
		if ( isset( $this->get_columns()['deleted_at'] ) ) {
			$conditions[] = 'deleted_at IS NULL';
		}
		if ( $scope->is_everything ) {
			return;
		}
		$choices = array();
		foreach ( $this->get_scope_columns() as $type => $column ) {
			$ids = $scope->get_ids( $type );
			if ( $ids ) {
				$choices[] = '%i IN (' . Database::list_placeholders( count( $ids ) ) . ')';
				array_push( $values, $column, ...$ids );
			}
		}
		$this->add_special_scope( $scope, $choices, $values );
		$conditions[] = $choices ? '( ' . implode( ' OR ', $choices ) . ' )' : '1 = 0';
	}

	/**
	 * Adds a way to belong to somebody that needs another table.
	 *
	 * @param AccessScope $scope   What the person may see.
	 * @param string[]    $choices Conditions so far. One of them is enough.
	 * @param list<mixed> $values  Values so far.
	 */
	protected function add_special_scope( AccessScope $scope, array &$choices, array &$values ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- For the tables that need it.
	}

	/**
	 * Adds a filter that needs more than one column. True when it was one.
	 *
	 * @param string      $filter     Name of the filter.
	 * @param mixed       $wanted     Its value.
	 * @param string[]    $conditions Conditions so far.
	 * @param list<mixed> $values     Values so far.
	 */
	protected function add_special_filter( string $filter, mixed $wanted, array &$conditions, array &$values ): bool { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- For lists that have such a filter.
		return false;
	}

	/**
	 * Adds the filters of a list.
	 *
	 * @param array<string, mixed> $filters    Value or list of values by filter.
	 * @param string[]             $conditions Conditions so far.
	 * @param list<mixed>          $values     Values so far.
	 * @throws InvalidArgumentException When a filter does not exist.
	 */
	protected function add_filters( array $filters, array &$conditions, array &$values ): void {
		global $wpdb;
		foreach ( $filters as $filter => $wanted ) {
			if ( $this->add_special_filter( $filter, $wanted, $conditions, $values ) ) {
				continue;
			}
			if ( isset( $this->get_text_filters()[ $filter ] ) && is_string( $wanted ) ) {
				$conditions[] = '%i LIKE %s';
				array_push( $values, $this->get_text_filters()[ $filter ], $wpdb->esc_like( $wanted ) . '%' );
				continue;
			}
			$column = $this->get_filters()[ $filter ] ?? throw new InvalidArgumentException( esc_html( $filter ) );
			$wanted = is_array( $wanted ) ? array_values( $wanted ) : array( is_bool( $wanted ) ? (int) $wanted : $wanted );
			if ( ! $wanted ) {
				$conditions[] = '1 = 0';
				continue;
			}
			$conditions[] = '%i IN (' . implode( ', ', array_fill( 0, count( $wanted ), '%s' ) ) . ')';
			array_push( $values, $column, ...$wanted );
		}
	}
}
