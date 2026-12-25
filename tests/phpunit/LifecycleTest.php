<?php
/**
 * Lifecycle: activation and deactivation.
 *
 * @package Performant\DisableComments
 */

namespace Performant\DisableComments\Tests;

use Performant\DisableComments\Lifecycle;
use Performant\DisableComments\Settings;
use WP_UnitTestCase;

/**
 * Covers Lifecycle.
 */
class LifecycleTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		delete_option( Settings::OPTION );
	}

	public function test_activation_adds_defaults_autoloaded() {
		Lifecycle::activate( false );
		$this->assertSame( Settings::defaults(), get_option( Settings::OPTION ) );
		$this->assertArrayHasKey( Settings::OPTION, wp_load_alloptions( true ) );
	}

	public function test_activation_keeps_a_stored_value() {
		update_option( Settings::OPTION, array( 'scope' => array( 'page' ) ) );
		Lifecycle::activate( false );
		$this->assertSame( array( 'scope' => array( 'page' ) ), get_option( Settings::OPTION ) );
	}

	public function test_deactivation_changes_nothing_and_schedules_nothing() {
		update_option( Settings::OPTION, array( 'scope' => array( 'page' ) ) );
		Lifecycle::deactivate();
		$this->assertSame( array( 'scope' => array( 'page' ) ), get_option( Settings::OPTION ) );
		foreach ( (array) _get_cron_array() as $events ) {
			foreach ( array_keys( (array) $events ) as $hook ) {
				$this->assertStringStartsNotWith( 'perfdc_', $hook );
			}
		}
	}

	public function test_admin_init_restores_a_missing_option() {
		// Not do_action( 'admin_init' ): core's own callbacks on it call WordPress.org.
		$this->assertNotFalse( has_action( 'admin_init', array( Lifecycle::class, 'ensure_option' ) ) );
		Lifecycle::ensure_option();
		$this->assertSame( Settings::defaults(), get_option( Settings::OPTION ) );
	}

	public function test_front_end_does_not_add_the_option() {
		$this->go_to( home_url() );
		$this->assertSame( Settings::defaults(), Settings::get() );
		$this->assertFalse( get_option( Settings::OPTION ) );
	}

	/**
	 * Network activation and new sites (multisite pass only).
	 *
	 * @group ms-required
	 */
	public function test_network_activation_and_new_sites() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Multisite only; runs in the multisite pass.' );
		}
		$a = self::factory()->blog->create();
		delete_blog_option( $a, Settings::OPTION );
		Lifecycle::activate( true );
		$this->assertSame( Settings::defaults(), get_blog_option( $a, Settings::OPTION ) );

		// Network::on_new_site also writes the defaults when nothing is stored on the network, so the
		// new-site result below cannot tell the two hooks apart. Check the wiring as well.
		$this->assertNotFalse( has_action( 'wp_initialize_site', array( Lifecycle::class, 'on_new_site' ) ) );
		update_site_option( 'active_sitewide_plugins', array( plugin_basename( PERFDC_FILE ) => time() ) );
		$b = self::factory()->blog->create();
		$this->assertSame( Settings::defaults(), get_blog_option( $b, Settings::OPTION ) );
	}
}
