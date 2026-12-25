<?php
/**
 * Network: the network setting and per-site override.
 *
 * @package Performant\DisableComments
 */

namespace Performant\DisableComments\Tests;

use Performant\DisableComments\Network;
use Performant\DisableComments\Scope;
use Performant\DisableComments\Settings;
use Performant\DisableComments\Tests\Lab\QueryCounter;
use WP_UnitTestCase;

/**
 * Covers Network (SPEC §9, §8 flow 7). Multisite only.
 *
 * @group ms-required
 */
class NetworkTest extends WP_UnitTestCase {

	/**
	 * The three sites.
	 *
	 * @var int[]
	 */
	private array $sites = array();

	public function set_up() {
		parent::set_up();
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Multisite only; runs in the multisite pass.' );
		}
		update_site_option( 'active_sitewide_plugins', array( plugin_basename( PERFDC_FILE ) => time() ) );
		delete_site_option( Network::OPTION );
		$this->sites = array( get_current_blog_id(), self::factory()->blog->create(), self::factory()->blog->create() );
		foreach ( $this->sites as $id ) {
			update_blog_option( $id, Settings::OPTION, Settings::defaults() );
		}
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		grant_super_admin( get_current_user_id() );
	}

	/**
	 * A network value with nothing left on.
	 *
	 * @param string|string[] $scope Scope.
	 * @return array<string,mixed>
	 */
	private function net( $scope ): array {
		return array(
			'scope'   => $scope,
			'left_on' => array(),
		);
	}

	private function off( int $site, string $type ): bool {
		switch_to_blog( $site );
		$off = Scope::is_off( $type );
		restore_current_blog();
		return $off;
	}

	public function test_network_save_applies_to_every_site() {
		$this->assertTrue( Network::save( $this->net( 'all' ) ) );
		foreach ( $this->sites as $id ) {
			$this->assertTrue( $this->off( $id, 'post' ) );
		}
		$this->assertSame( 'following', Network::status() );
	}

	public function test_a_site_with_its_own_setting_ignores_later_network_changes() {
		Network::save( $this->net( 'all' ) );
		switch_to_blog( $this->sites[1] );
		$this->assertTrue( Network::use_own( true ) );
		Settings::save( array( 'scope' => array( 'page' ) ) );
		$before = get_option( Settings::OPTION );
		$this->assertSame( 'own', Network::status() );
		restore_current_blog();

		Network::save( array( 'scope' => array( 'post' ) ) );
		$this->assertTrue( $this->off( $this->sites[1], 'page' ) );
		$this->assertFalse( $this->off( $this->sites[1], 'post' ) );
		$this->assertSame( $before, get_blog_option( $this->sites[1], Settings::OPTION ) );
	}

	public function test_a_site_administrator_cannot_save() {
		Network::save( $this->net( 'all' ) );
		$admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $admin );
		$result = Network::save( array( 'scope' => array( 'post' ) ) );
		$this->assertWPError( $result );
		$this->assertSame( 'perfdc_forbidden', $result->get_error_code() );
		$this->assertSame( 'all', Network::get()['scope'] );
	}

	public function test_a_new_site_follows_the_network_value() {
		Network::save( $this->net( array( 'post' ) ) );
		$new = self::factory()->blog->create();
		$this->assertTrue( $this->off( $new, 'post' ) );
		$this->assertFalse( $this->off( $new, 'page' ) );
	}

	public function test_clear_removes_the_copies() {
		Network::save( $this->net( 'all' ) );
		Network::clear();
		foreach ( $this->sites as $id ) {
			$this->assertArrayNotHasKey( 'network', get_blog_option( $id, Settings::OPTION ) );
		}
		$this->assertSame( 'none', Network::status() );
		$this->assertFalse( $this->off( $this->sites[0], 'product' ) );
	}

	public function test_a_following_site_makes_no_queries() {
		Network::save( $this->net( 'all' ) );
		get_option( Settings::OPTION );
		$queries = QueryCounter::during(
			static function () {
				for ( $i = 0; $i < 100; $i++ ) {
					Scope::is_off( 'post' );
				}
			}
		);
		$this->assertSame( 0, $queries );
	}
}
