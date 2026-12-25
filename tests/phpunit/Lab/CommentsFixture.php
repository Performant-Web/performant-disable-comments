<?php
/**
 * Lab: a post with stored comments of several types.
 *
 * @package Performant\DisableComments
 */

namespace Performant\DisableComments\Tests\Lab;

/**
 * Builds a published post with stored comments, for tests that must prove we never touch them.
 */
class CommentsFixture {

	/**
	 * A published, open post with approved comments, plus one pingback and one review.
	 *
	 * @param string $post_type Post type.
	 * @param int    $approved  Approved plain comments to create.
	 * @param array  $post_args Extra wp_insert_post() args, e.g. post_password.
	 * @return array{post_id: int, comment_ids: int[]}
	 */
	public static function post_with_comments( string $post_type = 'post', int $approved = 3, array $post_args = array() ): array {
		$post_id = wp_insert_post(
			array_merge(
				array(
					'post_type'      => $post_type,
					'post_status'    => 'publish',
					'post_title'     => 'Lab post ' . wp_generate_password( 6, false ),
					'post_content'   => 'Lab content.',
					'comment_status' => 'open',
					'ping_status'    => 'open',
				),
				$post_args
			)
		);

		$ids = array();
		for ( $i = 0; $i < $approved; $i++ ) {
			$ids[] = self::insert( $post_id, 'comment' );
		}
		$ids[] = self::insert( $post_id, 'pingback' );
		$ids[] = self::insert( $post_id, 'review' );

		return array(
			'post_id'     => (int) $post_id,
			'comment_ids' => $ids,
		);
	}

	/**
	 * Insert one approved comment of a type.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $type    Comment type.
	 * @return int
	 */
	private static function insert( int $post_id, string $type ): int {
		return (int) wp_insert_comment(
			array(
				'comment_post_ID'      => $post_id,
				'comment_type'         => $type,
				'comment_approved'     => 1,
				'comment_author'       => 'Lab author',
				'comment_author_email' => 'lab@example.org',
				'comment_content'      => "Lab {$type} comment.",
			)
		);
	}
}
