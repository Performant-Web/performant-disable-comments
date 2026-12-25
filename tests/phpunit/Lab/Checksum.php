<?php
/**
 * Lab: one hash of everything SPEC section 6.3 says we never write.
 *
 * @package Performant\DisableComments
 */

namespace Performant\DisableComments\Tests\Lab;

/**
 * Hashes the comment tables and the post fields we must never change.
 */
class Checksum {

	/**
	 * One hash of wp_comments, wp_commentmeta and the comment fields of wp_posts.
	 *
	 * @return string
	 */
	public static function take(): string {
		global $wpdb;
		// Table names come from $wpdb, no user input.
		// phpcs:disable WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
		$parts = array(
			$wpdb->get_results( "SELECT * FROM {$wpdb->comments} ORDER BY comment_ID", ARRAY_A ),
			$wpdb->get_results( "SELECT * FROM {$wpdb->commentmeta} ORDER BY meta_id", ARRAY_A ),
			$wpdb->get_results( "SELECT ID, comment_status, ping_status, comment_count FROM {$wpdb->posts} ORDER BY ID", ARRAY_A ),
		);
		// phpcs:enable
		return md5( wp_json_encode( $parts ) );
	}
}
