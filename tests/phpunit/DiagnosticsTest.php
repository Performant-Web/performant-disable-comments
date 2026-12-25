<?php
/**
 * Diagnostics: the plain-text support block.
 *
 * @package Performant\DisableComments
 */

namespace Performant\DisableComments\Tests;

use Performant\DisableComments\Admin\SettingsScreen;
use Performant\DisableComments\Diagnostics;
use Performant\DisableComments\Settings;
use Performant\DisableComments\Tests\Lab\QueryCounter;
use WP_UnitTestCase;

/**
 * Covers Diagnostics (SPEC §7 F10, CORE C8).
 */
class DiagnosticsTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		delete_option( Settings::OPTION );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
	}

	public function test_text_has_version_and_default_settings(): void {
		$text = Diagnostics::text();
		$this->assertStringContainsString( 'Plugin version: ' . PERFDC_VERSION, $text );
		$this->assertStringContainsString( 'scope: all', $text );
		$this->assertStringContainsString( 'left_on: product', $text );
	}

	public function test_text_has_nothing_personal(): void {
		$text = Diagnostics::text();
		$this->assertDoesNotMatchRegularExpression( '/[\w.+-]+@[\w-]+\.[\w.]+/', $text );
		$this->assertDoesNotMatchRegularExpression( '#https?://[^\s/]+/#', $text );
	}

	public function test_text_adds_no_queries_once_options_are_loaded(): void {
		Diagnostics::text();
		$this->assertSame( 0, QueryCounter::during( fn() => Diagnostics::text() ) );
	}

	public function test_site_health_gets_a_section(): void {
		set_current_screen( 'dashboard' );
		Diagnostics::register();
		$info = apply_filters( 'debug_information', array() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
		$this->assertArrayHasKey( 'performant-disable-comments', $info );
		$this->assertArrayHasKey( 'fields', $info['performant-disable-comments'] );
	}

	public function test_screen_shows_the_same_text_in_a_textarea(): void {
		ob_start();
		SettingsScreen::render();
		$html = (string) ob_get_clean();
		$this->assertStringContainsString( '<textarea', $html );
		$this->assertStringContainsString( 'readonly', $html );
		$this->assertStringContainsString( esc_textarea( Diagnostics::text() ), $html );
	}
}
