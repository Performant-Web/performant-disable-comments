<?php
/**
 * Settings: defaults and validated saving.
 *
 * @package Performant\DisableComments
 */

namespace Performant\DisableComments\Tests;

use Performant\DisableComments\Settings;
use WP_UnitTestCase;

/**
 * Covers Settings.
 */
class SettingsTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		delete_option( Settings::OPTION );
	}

	public function test_defaults_with_nothing_stored() {
		$this->assertSame(
			array(
				'scope'     => 'all',
				'left_on'   => array( 'product' ),
				'own'       => false,
				'keep_data' => false,
			),
			Settings::get()
		);
	}

	public function test_save_stores_and_drops_unknown_keys() {
		$this->assertTrue(
			Settings::save(
				array(
					'scope' => array( 'page' ),
					'bogus' => 1,
				)
			)
		);
		$this->assertSame( array( 'page' ), Settings::get()['scope'] );
		$this->assertArrayNotHasKey( 'bogus', get_option( Settings::OPTION ) );
	}

	public function test_unregistered_new_slug_is_rejected_and_nothing_changes() {
		Settings::save( array( 'scope' => array( 'page' ) ) );
		$before = serialize( get_option( Settings::OPTION ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
		$result = Settings::save( array( 'scope' => array( 'no_such_type' ) ) );
		$this->assertWPError( $result );
		$this->assertSame( 'perfdc_invalid_settings', $result->get_error_code() );
		$this->assertSame( $before, serialize( get_option( Settings::OPTION ) ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
	}

	public function test_bad_types_are_rejected() {
		$this->assertWPError( Settings::save( array( 'scope' => 'page' ) ) );
		$this->assertWPError( Settings::save( array( 'left_on' => 'post' ) ) );
		$this->assertWPError( Settings::save( array( 'own' => 'yes' ) ) );
	}

	public function test_stored_unregistered_slug_is_kept() {
		unregister_post_type( 'product' );
		$this->assertFalse( post_type_exists( 'product' ) );
		$this->assertTrue( Settings::save( array( 'scope' => 'all' ) ) );
		$this->assertContains( 'product', Settings::get()['left_on'] );
		$this->assertTrue( Settings::save( array( 'left_on' => array( 'post' ) ) ) );
		$this->assertContains( 'product', Settings::get()['left_on'] );
	}

	public function test_too_large_is_rejected_and_writes_nothing() {
		$slugs = array();
		for ( $i = 0; $i < 45; $i++ ) {
			$slug = sprintf( 'perfdc_long_%08d', $i );
			register_post_type( $slug );
			$slugs[] = $slug;
		}
		$result = Settings::save( array( 'scope' => $slugs ) );
		$this->assertWPError( $result );
		$this->assertSame( 'perfdc_settings_too_large', $result->get_error_code() );
		$this->assertFalse( get_option( Settings::OPTION ) );
	}

	public function test_saving_the_same_value_twice_returns_true() {
		$this->assertTrue( Settings::save( array( 'scope' => array( 'page' ) ) ) );
		$this->assertTrue( Settings::save( array( 'scope' => array( 'page' ) ) ) );
	}
}
