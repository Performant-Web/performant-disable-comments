<?php
/**
 * Code that creates comments on purpose still works.
 *
 * @package Performant\DisableComments
 */

namespace Performant\DisableComments\Tests;

use Performant\DisableComments\Closer;
use Performant\DisableComments\Settings;
use Performant\DisableComments\Tests\Lab\FrontRequest;
use WP_UnitTestCase;

/**
 * Covers SPEC §6.7, flow 8.
 */
class InsertCommentTest extends WP_UnitTestCase {

	public function test_insert_comment_works_on_an_off_post_and_stays_hidden() {
		delete_option( Settings::OPTION );
		Closer::register();
		$post_id = self::factory()->post->create( array( 'comment_status' => 'open' ) );

		$id = wp_insert_comment(
			array(
				'comment_post_ID'  => $post_id,
				'comment_content'  => 'Inserted on purpose.',
				'comment_approved' => 1,
			)
		);

		$this->assertGreaterThan( 0, $id );
		$this->assertNotNull( get_comment( $id ) );
		$res = FrontRequest::get( get_permalink( $post_id ) );
		$this->assertStringNotContainsString( 'Inserted on purpose.', $res['html'] );
	}

	/**
	 * Control: without Closer the inserted comment does show, so the hidden check above is meaningful.
	 */
	public function test_inserted_comment_shows_without_closer() {
		delete_option( Settings::OPTION );
		Closer::unregister();
		$post_id = self::factory()->post->create( array( 'comment_status' => 'open' ) );
		wp_insert_comment(
			array(
				'comment_post_ID'  => $post_id,
				'comment_content'  => 'Inserted on purpose.',
				'comment_approved' => 1,
			)
		);

		$res = FrontRequest::get( get_permalink( $post_id ) );

		$this->assertStringContainsString( 'Inserted on purpose.', $res['html'] );
	}
}
