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
	 * Purges recorded with the blog id they ran on.
	 *
	 * @var int[]
	 */
	private array $blogs = array();

	public function record_blog() {
		$this->blogs[] = get_current_blog_id();
	}

	private function network_setup(): array {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Multisite only; runs in the multisite pass.' );
		}
		update_site_option( 'active_sitewide_plugins', array( plugin_basename( PERFDC_FILE ) => time() ) );
		delete_site_option( Network::OPTION );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		grant_super_admin( get_current_user_id() );
		$sites = array( self::factory()->blog->create(), self::factory()->blog->create(), self::factory()->blog->create() );
		add_action( 'litespeed_purge_all', array( $this, 'record_blog' ) );
		return $sites;
	}

	private static function network_value(): array {
		return array(
			'scope'   => array( 'page' ),
			'left_on' => array(),
		);
	}

	/**
	 * Each following site is purged once in its own context; an own site is not.
	 *
	 * @group ms-required
	 */
	public function test_changed_network_save_clears_each_following_site_once() {
		$sites = $this->network_setup();
		switch_to_blog( $sites[0] );
		update_option( Settings::OPTION, array_merge( Settings::defaults(), array( 'own' => true ) ) );
		restore_current_blog();
		$this->blogs = array();

		$this->assertTrue( Network::save( self::network_value() ) );
		$seen = array_count_values( $this->blogs );
		$this->assertArrayNotHasKey( $sites[0], $seen );
		$this->assertSame( 1, $seen[ $sites[1] ] ?? 0 );
		$this->assertSame( 1, $seen[ $sites[2] ] ?? 0 );

		$this->blogs = array();
		$this->assertTrue( Network::save( self::network_value() ) );
		$this->assertSame( array(), $this->blogs );
	}

	/**
	 * Clearing the network setting purges each following site once.
	 *
	 * @group ms-required
	 */
	public function test_network_clear_clears_each_following_site_once() {
		$sites = $this->network_setup();
		Network::save( self::network_value() );
		$this->blogs = array();

		$this->assertTrue( Network::clear() );
		$seen = array_count_values( $this->blogs );
		$this->assertSame( 1, $seen[ $sites[1] ] ?? 0 );
		$this->assertSame( 1, $seen[ $sites[2] ] ?? 0 );

		$this->blogs = array();
		Network::clear();
		$this->assertSame( array(), $this->blogs );
	}

	/**
	 * Returning to the network setting purges after the copy is stored.
	 *
	 * @group ms-required
	 */
	public function test_use_own_false_clears_after_network_copy_is_stored() {
		$sites = $this->network_setup();
		switch_to_blog( $sites[0] );
		update_option( Settings::OPTION, array_merge( Settings::defaults(), array( 'own' => true ) ) );
		Network::save( self::network_value() );
		$copies = array();
		$probe  = function () use ( &$copies ) {
			$stored   = get_option( Settings::OPTION );
			$copies[] = $stored['network'] ?? null;
		};
		add_action( 'litespeed_purge_all', $probe );

		$this->assertTrue( Network::use_own( false ) );
		remove_action( 'litespeed_purge_all', $probe );
		restore_current_blog();

		$this->assertNotEmpty( $copies );
		$this->assertSame( self::network_value(), end( $copies ) );
	}
}
