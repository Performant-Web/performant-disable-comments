<?php
/**
 * Admin\SettingsScreen: the Network Admin page and the site screen's network states.
 *
 * @package Performant\DisableComments
 */

// phpcs:disable WordPress.WP.GlobalVariablesOverride.Prohibited

namespace Performant\DisableComments\Tests\Admin;

use Performant\DisableComments\Admin\SettingsScreen;
use Performant\DisableComments\Constants;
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

	/**
	 * A site with its own setting, created with the current user as its administrator so `use_own()` may save there.
	 */
	private function site_with_own_setting(): int {
		$blog = self::factory()->blog->create( array( 'user_id' => get_current_user_id() ) );
		switch_to_blog( $blog );
		Network::use_own( true );
		restore_current_blog();
		return $blog;
	}

	public function test_the_count_line_counts_sites_that_follow_and_sites_with_their_own_setting(): void {
		$this->become( true );
		Network::save(
			array(
				'scope'   => 'all',
				'left_on' => array(),
			)
		);
		$this->site_with_own_setting();
		self::factory()->blog->create();
		// Three sites in all, the main site included: two follow the network, one has its own setting.
		$this->assertStringContainsString( '2 sites follow this setting. 1 site has its own setting.', $this->html( 'render_network' ) );
	}

	public function test_the_count_line_says_zero_sites_have_their_own_setting_when_none_do(): void {
		$this->become( true );
		Network::save(
			array(
				'scope'   => 'all',
				'left_on' => array(),
			)
		);
		self::factory()->blog->create();
		$this->assertStringContainsString( '2 sites follow this setting. 0 sites have their own setting.', $this->html( 'render_network' ) );
	}

	public function test_the_count_line_uses_singular_forms_for_one_site(): void {
		$this->become( true );
		Network::save(
			array(
				'scope'   => 'all',
				'left_on' => array(),
			)
		);
		// Two sites in all: the main site follows the network, the other has its own setting.
		$this->site_with_own_setting();
		$this->assertStringContainsString( '1 site follows this setting. 1 site has its own setting.', $this->html( 'render_network' ) );
	}

	public function test_network_screen_shows_the_discussion_constant_line(): void {
		$this->become( true );
		Constants::override( array( Constants::DISCUSSION_PAGE => true ) );
		$html = $this->html( 'render_network' );
		Constants::override( null );
		$this->assertStringContainsString( 'Discussion settings kept by PERFDC_KEEP_DISCUSSION_PAGE', $html );
	}
}
