<?php
/**
 * The lab: helpers every later test uses.
 *
 * @package Performant\DisableComments
 */

namespace Performant\DisableComments\Tests;

use Performant\DisableComments\Tests\Lab\Checksum;
use Performant\DisableComments\Tests\Lab\CommentsFixture;
use Performant\DisableComments\Tests\Lab\FrontRequest;
use Performant\DisableComments\Tests\Lab\ProductType;
use Performant\DisableComments\Tests\Lab\QueryCounter;
use WP_UnitTestCase;

/**
 * Covers the Lab helpers.
 */
class LabTest extends WP_UnitTestCase {

	public function tear_down() {
		ProductType::unregister();
		parent::tear_down();
	}

	public function test_fixture_builds_post_and_comments() {
		$made = CommentsFixture::post_with_comments();
		$post = get_post( $made['post_id'] );

		$this->assertSame( 'open', $post->comment_status );
		$this->assertSame( 'open', $post->ping_status );
		$this->assertCount( 5, $made['comment_ids'] );
		$found  = get_comments(
			array(
				'post_id' => $made['post_id'],
				'type'    => 'all',
			)
		);
		$counts = array_count_values( wp_list_pluck( $found, 'comment_type' ) );
		$this->assertSame( 3, $counts['comment'] );
		$this->assertSame( 1, $counts['pingback'] );
		$this->assertSame( 1, $counts['review'] );
	}

	public function test_checksum_is_stable_on_reads_and_changes_on_writes() {
		$made   = CommentsFixture::post_with_comments();
		$before = Checksum::take();

		get_comments( array( 'post_id' => $made['post_id'] ) );
		$this->assertSame( $before, Checksum::take() );

		wp_update_comment(
			array(
				'comment_ID'      => $made['comment_ids'][0],
				'comment_content' => 'Changed.',
			)
		);
		$this->assertNotSame( $before, Checksum::take() );
	}

	public function test_front_request_pretty_permalinks() {
		$this->set_permalink_structure( '/%postname%/' );
		$made = CommentsFixture::post_with_comments();

		$found = FrontRequest::get( get_permalink( $made['post_id'] ) );
		$this->assertSame( 200, $found['status'] );
		$this->assertStringContainsString( get_the_title( $made['post_id'] ), $found['html'] );

		$missing = FrontRequest::get( home_url( '/no-such-post-here/' ) );
		$this->assertSame( 404, $missing['status'] );
	}

	public function test_front_request_plain_permalinks() {
		$this->set_permalink_structure( '' );
		$made = CommentsFixture::post_with_comments();

		$found = FrontRequest::get( get_permalink( $made['post_id'] ) );
		$this->assertSame( 200, $found['status'] );
		$this->assertStringContainsString( get_the_title( $made['post_id'] ), $found['html'] );
		$this->assertIsArray( $found['headers'] );
		$this->assertIsArray( $found['scripts'] );
	}

	public function test_product_type_supports_comments() {
		ProductType::register();
		$this->assertTrue( post_type_supports( 'product', 'comments' ) );
	}

	public function test_query_counter() {
		global $wpdb;
		$count = QueryCounter::during(
			static function () use ( $wpdb ) {
				return $wpdb->get_var( 'SELECT 1' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			}
		);
		$this->assertSame( 1, $count );
	}
}
