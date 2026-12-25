<?php
/**
 * Lab: run uninstall.php as WordPress does.
 *
 * @package Performant\DisableComments
 */

namespace Performant\DisableComments\Tests\Lab;

/**
 * Includes uninstall.php with WP_UNINSTALL_PLUGIN defined.
 */
class Uninstaller {

	/**
	 * Run uninstall.php.
	 */
	public static function run(): void {
		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', plugin_basename( PERFDC_FILE ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Core's name.
		}
		include dirname( PERFDC_FILE ) . '/uninstall.php';
	}
}
