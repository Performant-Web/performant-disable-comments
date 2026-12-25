<?php
/**
 * Lab: counts database queries.
 *
 * @package Performant\DisableComments
 */

namespace Performant\DisableComments\Tests\Lab;

/**
 * Counts the queries a callable runs.
 */
class QueryCounter {

	/**
	 * The change in $wpdb->num_queries while $callback runs.
	 *
	 * @param callable $callback Code to measure.
	 * @return int
	 */
	public static function during( callable $callback ): int {
		global $wpdb;
		$before = $wpdb->num_queries;
		$callback();
		return $wpdb->num_queries - $before;
	}
}
