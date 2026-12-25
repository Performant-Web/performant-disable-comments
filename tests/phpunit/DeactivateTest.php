<?php
/**
 * Deactivation loses nothing.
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
use WP_UnitTestCase;

/**
 * Covers SPEC §6.8, flow 3.
 */
class DeactivateTest extends WP_UnitTestCase {

	public function test_removing_the_filters_shows_comments_again_and_changes_nothing() {
		delete_option( Settings::OPTION );
		$fx     = CommentsFixture::post_with_comments();
		$before = Checksum::take();

		Closer::register();
		$this->assertFalse( comments_open( $fx['post_id'] ) );
		Closer::unregister();

		$this->assertTrue( comments_open( $fx['post_id'] ) );
		$this->go_to( get_permalink( $fx['post_id'] ) );
		$this->assertSame( 5, count( apply_filters( 'comments_array', get_comments( array( 'post_id' => $fx['post_id'], 'type' => 'all' ) ), $fx['post_id'] ) ) );
		$this->assertSame( $before, Checksum::take() );
	}
}
