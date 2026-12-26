<?php
/**
 * Saving the settings clears page caches (SPEC §4, §9; issue #38).
 *
 * @package Performant\DisableComments
 */

namespace Performant\DisableComments\Tests;

use Performant\DisableComments\Network;
use Performant\DisableComments\Settings;
use WP_UnitTestCase;

/**
 * Covers the page-cache flush after a changed save. LiteSpeed's documented purge action stands in
 * for every cache plugin: it is the one we can observe without installing one.
 */
class CacheFlushTest extends WP_UnitTestCase {

	/**
	 * Purge calls seen by the observer.
	 *
	 * @var int
	 */
	private int $purges = 0;

	public function set_up() {
		parent::set_up();
		delete_option( Settings::OPTION );
		$this->purges = 0;
		add_action( 'litespeed_purge_all', array( $this, 'count_purge' ) );
	}

	public function tear_down() {
		remove_action( 'litespeed_purge_all', array( $this, 'count_purge' ) );
		parent::tear_down();
	}

	public function count_purge() {
		++$this->purges;
	}

	public function test_changed_save_clears_page_caches_once() {
		$this->assertTrue( Settings::save( array( 'scope' => array( 'page' ) ) ) );
		$this->assertSame( 1, $this->purges );
	}

	public function test_unchanged_save_does_not_clear_page_caches() {
		Settings::save( array( 'scope' => array( 'page' ) ) );
		$this->purges = 0;
		$this->assertTrue( Settings::save( array( 'scope' => array( 'page' ) ) ) );
		$this->assertSame( 0, $this->purges );
	}

	public function test_rejected_save_does_not_clear_page_caches() {
		$this->assertWPError( Settings::save( array( 'scope' => 'page' ) ) );
		$this->assertSame( 0, $this->purges );
	}

	/**
	 * A changed network save clears caches; an unchanged one does not. Multisite only.
	 *
	 * @group ms-required
	 */
	public function test_changed_network_save_clears_page_caches_once() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Multisite only; runs in the multisite pass.' );
		}
		update_site_option( 'active_sitewide_plugins', array( plugin_basename( PERFDC_FILE ) => time() ) );
		delete_site_option( Network::OPTION );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		grant_super_admin( get_current_user_id() );

		$value = array(
			'scope'   => array( 'page' ),
			'left_on' => array(),
		);
		$this->assertTrue( Network::save( $value ) );
		$this->assertSame( 1, $this->purges );

		$this->purges = 0;
		$this->assertTrue( Network::save( $value ) );
		$this->assertSame( 0, $this->purges );
	}
}
