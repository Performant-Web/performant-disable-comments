<?php
/**
 * No comment is ever written, across the plugin's whole life.
 *
 * @package Performant\DisableComments
 */

namespace Performant\DisableComments\Tests;

use Performant\DisableComments\Lifecycle;
use Performant\DisableComments\Settings;
use Performant\DisableComments\Tests\Lab\Checksum;
use Performant\DisableComments\Tests\Lab\CommentsFixture;
use Performant\DisableComments\Tests\Lab\FrontRequest;
use Performant\DisableComments\Tests\Lab\Uninstaller;
use WP_UnitTestCase;

/**
 * Covers SPEC §6.3, §12 and flow 1.
 */
class NoWritesTest extends WP_UnitTestCase {

	public function test_activate_save_request_deactivate_and_uninstall_change_no_comment() {
		delete_option( Settings::OPTION );
		$fx     = CommentsFixture::post_with_comments();
		$before = Checksum::take();

		Lifecycle::activate();
		$this->assertSame( $before, Checksum::take(), 'activate' );

		$this->assertTrue( Settings::save( array( 'scope' => array( 'page' ) ) ) );
		$this->assertSame( $before, Checksum::take(), 'save' );

		FrontRequest::get( get_permalink( $fx['post_id'] ) );
		$this->assertSame( $before, Checksum::take(), 'front-end request' );

		Lifecycle::deactivate();
		$this->assertSame( $before, Checksum::take(), 'deactivate' );

		Uninstaller::run();
		$this->assertSame( $before, Checksum::take(), 'uninstall' );
		$this->assertFalse( get_option( Settings::OPTION ), 'uninstall removes the option' );
	}
}
