<?php
/**
 * Admin\SettingsScreen: the Network Admin page and the site screen's network states.
 *
 * @package Performant\DisableComments
 */

// phpcs:disable WordPress.WP.GlobalVariablesOverride.Prohibited

namespace Performant\DisableComments\Tests\Admin;

use Performant\DisableComments\Admin\SettingsScreen;
use Performant\DisableComments\Network;
use Performant\DisableComments\Settings;
use WP_UnitTestCase;

/**
 * Covers SPEC §9 Admin network states and §8 flow 7. Multisite only.
 *
 * @group ms-required
 */
class NetworkScreenTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Multisite only; runs in the multisite pass.' );
		}
		update_site_option( 'active_sitewide_plugins', array( plugin_basename( PERFDC_FILE ) => time() ) );
		delete_site_option( Network::OPTION );
		update_option( Settings::OPTION, Settings::defaults() );
		$GLOBALS['menu']    = array();
		$GLOBALS['submenu'] = array();
	}

	public function tear_down() {
		SettingsScreen::unregister();
		unset( $GLOBALS['menu'], $GLOBALS['submenu'], $GLOBALS['admin_page_hooks'], $GLOBALS['_registered_pages'] );
		parent::tear_down();
	}

	private function become( bool $super ): void {
		$id = self::factory()->user->create( array( 'role' => 'administrator' ) );
		if ( $super ) {
			grant_super_admin( $id );
		}
		wp_set_current_user( $id );
	}

	private function html( string $method ): string {
		ob_start();
		SettingsScreen::$method();
		return html_entity_decode( (string) ob_get_clean(), ENT_QUOTES );
	}

	private function network_menu_has_page(): bool {
		foreach ( $GLOBALS['submenu']['settings.php'] ?? array() as $item ) {
			if ( SettingsScreen::SLUG === $item[2] ) {
				return true;
			}
		}
		return false;
	}

	public function test_a_super_admin_gets_the_network_page_with_the_scope(): void {
		$this->become( true );
		SettingsScreen::add_network_page();
		$this->assertTrue( $this->network_menu_has_page() );
		$html = $this->html( 'render_network' );
		$this->assertStringContainsString( 'Turn comments off for', $html );
		$this->assertStringContainsString( 'Save network setting', $html );
		$this->assertStringContainsString( 'Stop using a network setting', $html );
	}

	public function test_a_site_administrator_gets_no_network_page(): void {
		$this->become( false );
		SettingsScreen::add_network_page();
		$this->assertFalse( $this->network_menu_has_page() );
		$this->expectException( \WPDieException::class );
		SettingsScreen::render_network();
	}

	public function test_a_following_site_says_so_and_offers_its_own_setting(): void {
		$this->become( true );
		Network::save(
			array(
				'scope'   => 'all',
				'left_on' => array(),
			)
		);
		$html = $this->html( 'render' );
		$this->assertStringContainsString( 'This site follows the network setting.', $html );
		$this->assertStringContainsString( "Use this site's setting", $html );
	}

	public function test_a_site_with_its_own_setting_says_network_changes_do_not_apply(): void {
		$this->become( true );
		Network::save(
			array(
				'scope'   => 'all',
				'left_on' => array(),
			)
		);
		Network::use_own( true );
		$this->assertStringContainsString( "This site uses its own setting. Network changes don't apply here.", $this->html( 'render' ) );
	}
}
