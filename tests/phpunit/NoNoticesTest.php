<?php
/**
 * No notices of ours, and one admin page (PRINCIPLES P1, P2).
 *
 * @package Performant\DisableComments
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound, WordPress.WP.GlobalVariablesOverride.Prohibited

namespace Performant\DisableComments\Tests;

use Performant\DisableComments\Admin\SettingsScreen;
use WP_UnitTestCase;

/**
 * The plugin prints nothing on `admin_notices` and registers exactly one admin page.
 */
class NoNoticesTest extends WP_UnitTestCase {

	public function tear_down() {
		SettingsScreen::unregister();
		unset( $GLOBALS['menu'], $GLOBALS['submenu'], $GLOBALS['admin_page_hooks'], $GLOBALS['_registered_pages'] );
		parent::tear_down();
	}

	public function test_admin_notices_print_nothing_of_ours(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		foreach ( array( 'index.php', 'plugins.php', 'edit.php' ) as $screen ) {
			set_current_screen( $screen );
			ob_start();
			do_action( 'admin_notices' );
			do_action( 'all_admin_notices' );
			$out = (string) ob_get_clean();
			$this->assertStringNotContainsString( 'perfdc', $out, $screen );
			$this->assertStringNotContainsString( 'Disable Comments', $out, $screen );
		}
	}

	public function test_exactly_one_admin_page_is_registered(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$GLOBALS['menu']    = array();
		$GLOBALS['submenu'] = array();
		SettingsScreen::register();
		do_action( 'admin_menu' );
		$count = 0;
		foreach ( (array) ( $GLOBALS['submenu'] ?? array() ) as $items ) {
			foreach ( $items as $item ) {
				if ( SettingsScreen::SLUG === $item[2] ) {
					++$count;
				}
			}
		}
		$this->assertSame( 1, $count );
		$this->assertArrayNotHasKey( SettingsScreen::SLUG, (array) ( $GLOBALS['admin_page_hooks'] ?? array() ) );
	}
}
