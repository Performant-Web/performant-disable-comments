<?php
/**
 * Product reviews survive the defaults.
 *
 * @package Performant\DisableComments
 */

// Tests call core filters directly and use compact one-line argument arrays.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound, WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound

namespace Performant\DisableComments\Tests;

use Performant\DisableComments\Closer;
use Performant\DisableComments\Settings;
use Performant\DisableComments\Tests\Lab\Checksum;
use Performant\DisableComments\Tests\Lab\CommentsFixture;
use Performant\DisableComments\Tests\Lab\ProductType;
use WP_UnitTestCase;

/**
 * Covers SPEC flow 5, §6.7.
 */
class ProductReviewsTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		delete_option( Settings::OPTION );
		ProductType::register();
		Closer::register();
	}

	public function tear_down() {
		ProductType::unregister();
		parent::tear_down();
	}

	public function test_defaults_keep_product_reviews() {
		$fx = CommentsFixture::post_with_comments( 'product' );

		$this->assertTrue( comments_open( $fx['post_id'] ) );
		$this->assertCount( 5, apply_filters( 'comments_array', get_comments( array( 'post_id' => $fx['post_id'], 'type' => 'all' ) ), $fx['post_id'] ) );
	}

	public function test_removing_product_from_left_on_closes_and_hides_without_writes() {
		$fx = CommentsFixture::post_with_comments( 'product' );
		Settings::save( array( 'left_on' => array() ) );
		$before = Checksum::take();

		$this->assertFalse( comments_open( $fx['post_id'] ) );
		$this->assertSame( array(), apply_filters( 'comments_array', get_comments( array( 'post_id' => $fx['post_id'], 'type' => 'all' ) ), $fx['post_id'] ) );
		$this->assertSame( $before, Checksum::take() );
	}
}
