<?php
/**
 * How much AI was used.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Extension\Definition;
use Pressylo\Platform\Data\Moment;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only numbers. What was asked and answered is not kept.
 */
final class AiUsageRepository extends Repository {

	/**
	 * Counts one answer.
	 *
	 * @param int      $user_id  Who has asked. 0 for the system.
	 * @param AiTask   $task     What for.
	 * @param string   $provider Key of the service.
	 * @param AiAnswer $answer   The answer.
	 * @param int      $cost     In millionths of a US dollar.
	 */
	public function add( int $user_id, AiTask $task, string $provider, AiAnswer $answer, int $cost ): void {
		$this->database->execute(
			'INSERT INTO %i ( used_on, user_id, feature, provider, model, input_count, output_count, request_count, cost_micro ) VALUES ( %s, %d, %s, %s, %s, %d, %d, 1, %d ) ON DUPLICATE KEY UPDATE input_count = input_count + VALUES( input_count ), output_count = output_count + VALUES( output_count ), request_count = request_count + 1, cost_micro = cost_micro + VALUES( cost_micro )',
			array( $this->get_full_table_name(), wp_date( 'Y-m-d' ), $user_id, $task->value, $provider, mb_substr( $answer->model, 0, 100 ), $answer->input_tokens, $answer->output_tokens, $cost )
		);
	}

	/**
	 * What was spent this month.
	 *
	 * @param int $user_id One person. 0 for all.
	 * @return int In millionths of a US dollar.
	 */
	public function get_spent( int $user_id = 0 ): int {
		return (int) $this->database->select_value(
			'SELECT SUM( cost_micro ) FROM %i WHERE used_on >= %s' . ( $user_id ? ' AND user_id = %d' : '' ),
			array( $this->get_full_table_name(), wp_date( 'Y-m-01' ), ...( $user_id ? array( $user_id ) : array() ) )
		);
	}

	/**
	 * Sums of a time, the most expensive first.
	 *
	 * @param 'feature'|'user_id'|'model'|'used_on' $column What is put together.
	 * @param string                                $from   First day.
	 * @param string                                $until  Last day.
	 * @return list<array{name: string, request_count: int, cost_micro: int}>
	 */
	public function sum_by( string $column, string $from, string $until ): array {
		return array_map(
			static fn( array $row ): array => array(
				'name'          => (string) $row['name'],
				'request_count' => (int) $row['requests'],
				'cost_micro'    => (int) $row['cost'],
			),
			$this->database->select_rows( 'SELECT %i AS name, SUM( request_count ) AS requests, SUM( cost_micro ) AS cost FROM %i WHERE used_on BETWEEN %s AND %s GROUP BY name ORDER BY cost DESC, requests DESC LIMIT 100', array( $column, $this->get_full_table_name(), $from, $until ) )
		);
	}

	/**
	 * How many old rows there are.
	 *
	 * @param string $before Moment in UTC.
	 */
	public function count_old( string $before ): int {
		return (int) $this->database->select_value( 'SELECT COUNT(*) FROM %i WHERE used_on < %s', array( $this->get_full_table_name(), substr( $before, 0, 10 ) ) );
	}

	/**
	 * Deletes old rows.
	 *
	 * @param string $before Moment in UTC.
	 * @param int    $most   How many at once.
	 */
	public function delete_old( string $before, int $most ): int {
		return $this->database->execute( 'DELETE FROM %i WHERE used_on < %s ORDER BY used_on LIMIT %d', array( $this->get_full_table_name(), substr( $before, 0, 10 ), $most ) );
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'ai_usage';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'            => 'int',
			'used_on'       => 'text',
			'user_id'       => 'int',
			'feature'       => 'text',
			'provider'      => 'text',
			'model'         => 'text',
			'input_count'   => 'int',
			'output_count'  => 'int',
			'request_count' => 'int',
			'cost_micro'    => 'int',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				used_on date NOT NULL,
				user_id bigint(20) unsigned NOT NULL,
				feature varchar(30) NOT NULL,
				provider varchar(40) NOT NULL,
				model varchar(100) NOT NULL,
				input_count bigint(20) unsigned NOT NULL,
				output_count bigint(20) unsigned NOT NULL,
				request_count int(10) unsigned NOT NULL,
				cost_micro bigint(20) unsigned NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY day_user_feature_model (used_on,user_id,feature,model)';
	}
}
