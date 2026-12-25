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
use Performant\DisableComments\Tests\Lab\FrontRequest;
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
		$res = FrontRequest::get( get_permalink( $fx['post_id'] ) );
		$this->assertStringContainsString( 'Lab comment comment.', $res['html'] );
		$this->assertSame( $before, Checksum::take() );
	}
}
