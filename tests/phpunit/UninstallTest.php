<?php
/**
 * Uninstall removes the two options only, unless "keep data" is ticked.
 *
 * @package Performant\DisableComments
 */

namespace Performant\DisableComments\Tests;

use Performant\DisableComments\Network;
use Performant\DisableComments\Settings;
use Performant\DisableComments\Tests\Lab\Uninstaller;
use WP_UnitTestCase;

/**
 * Covers uninstall.php (SPEC §14, §9 Stored).
 */
class UninstallTest extends WP_UnitTestCase {

	/**
	 * The defaults with `keep_data` set.
	 *
	 * @param bool $keep Keep data.
	 * @return array<string,mixed>
	 */
	private function settings( bool $keep ): array {
		return array_merge( Settings::defaults(), array( 'keep_data' => $keep ) );
	}

	public function test_defaults_are_deleted() {
		update_option( Settings::OPTION, Settings::defaults() );
		Uninstaller::run();
		$this->assertFalse( get_option( Settings::OPTION ) );
	}

	public function test_keep_data_keeps_the_option_unchanged() {
		update_option( Settings::OPTION, $this->settings( true ) );
		$before = get_option( Settings::OPTION );
		Uninstaller::run();
		$this->assertSame( $before, get_option( Settings::OPTION ) );
	}

	/**
	 * Three sites, one keeping its data.
	 *
	 * @group ms-required
	 */
	public function test_multisite_only_the_site_that_keeps_data_keeps_it() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Multisite only; runs in the multisite pass.' );
		}
		$sites = $this->three_sites( false );
		update_blog_option( $sites[2], Settings::OPTION, $this->settings( true ) );

		Uninstaller::run();

		$this->assertFalse( get_blog_option( $sites[0], Settings::OPTION ) );
		$this->assertFalse( get_blog_option( $sites[1], Settings::OPTION ) );
		$this->assertSame( $this->settings( true ), get_blog_option( $sites[2], Settings::OPTION ) );
		$this->assertFalse( get_site_option( Network::OPTION ) );
	}

	/**
	 * The main site's "keep data" also keeps the network setting.
	 *
	 * @group ms-required
	 */
	public function test_multisite_main_site_keep_data_keeps_the_network_option() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Multisite only; runs in the multisite pass.' );
		}
		$sites = $this->three_sites( true );

		Uninstaller::run();

		$this->assertSame( $this->settings( true ), get_blog_option( $sites[0], Settings::OPTION ) );
		$this->assertFalse( get_blog_option( $sites[1], Settings::OPTION ) );
		$this->assertFalse( get_blog_option( $sites[2], Settings::OPTION ) );
		$this->assertNotFalse( get_site_option( Network::OPTION ) );
	}

	/**
	 * The main site and two more, all with the option, plus the network option.
	 *
	 * @param bool $main_keeps Whether the main site keeps its data.
	 * @return int[]
	 */
	private function three_sites( bool $main_keeps ): array {
		$sites = array( get_main_site_id(), self::factory()->blog->create(), self::factory()->blog->create() );
		foreach ( $sites as $id ) {
			update_blog_option( $id, Settings::OPTION, $this->settings( false ) );
		}
		update_blog_option( $sites[0], Settings::OPTION, $this->settings( $main_keeps ) );
		update_site_option(
			Network::OPTION,
			array(
				'scope'   => 'all',
				'left_on' => array(),
			)
		);
		return $sites;
	}
}
