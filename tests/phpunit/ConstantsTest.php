<?php
/**
 * Constants: the two wp-config constants.
 *
 * @package Performant\DisableComments
 */

namespace Performant\DisableComments\Tests;

use Performant\DisableComments\Constants;
use WP_UnitTestCase;

/**
 * Covers Constants (SPEC §7 F11, §9).
 */
class ConstantsTest extends WP_UnitTestCase {

	public function tear_down() {
		Constants::override( null );
		parent::tear_down();
	}

	public function test_no_value_is_unset() {
		Constants::override( array() );
		$this->assertSame( 'unset', Constants::state( Constants::DISCUSSION_PAGE ) );
		$this->assertFalse( Constants::keep_discussion_page() );
		$this->assertFalse( Constants::keep_comments_template() );
	}

	public function test_true_is_on() {
		Constants::override(
			array(
				Constants::DISCUSSION_PAGE   => true,
				Constants::COMMENTS_TEMPLATE => true,
			)
		);
		$this->assertSame( 'on', Constants::state( Constants::DISCUSSION_PAGE ) );
		$this->assertTrue( Constants::keep_discussion_page() );
		$this->assertTrue( Constants::keep_comments_template() );
	}

	/**
	 * Defined non-true values are ignored.
	 *
	 * @dataProvider other_values
	 * @param mixed $value A defined, non-true value.
	 */
	public function test_other_values_are_ignored( $value ) {
		Constants::override( array( Constants::COMMENTS_TEMPLATE => $value ) );
		$this->assertSame( 'ignored', Constants::state( Constants::COMMENTS_TEMPLATE ) );
		$this->assertFalse( Constants::keep_comments_template() );
	}

	public function other_values(): array {
		return array( array( 'false' ), array( 'true' ), array( 1 ), array( false ) );
	}

	public function test_unknown_name_is_unset() {
		Constants::override( array( 'SOMETHING_ELSE' => true ) );
		$this->assertSame( 'unset', Constants::state( 'SOMETHING_ELSE' ) );
	}

	public function test_override_null_restores_real_reading() {
		Constants::override( array( Constants::DISCUSSION_PAGE => true ) );
		Constants::override( null );
		$this->assertSame( defined( Constants::DISCUSSION_PAGE ) ? 'on' : 'unset', Constants::state( Constants::DISCUSSION_PAGE ) );
		$this->assertFalse( defined( Constants::DISCUSSION_PAGE ) );
		$this->assertSame( 'unset', Constants::state( Constants::DISCUSSION_PAGE ) );
	}
}
