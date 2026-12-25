<?php
/**
 * Constants and WP-CLI signatures PHPStan can't see (defined by WordPress and WP-CLI at runtime).
 *
 * @package Performant\DisableComments
 */

// phpcs:disable Squiz.Commenting, Generic.Files.OneObjectStructurePerFile

namespace {

	define( 'WP_UNINSTALL_PLUGIN', 'performant-disable-comments/performant-disable-comments.php' );

	/**
	 * WP-CLI's class, as src/Cli.php and Plugin.php call it. WP-CLI defines the real one at runtime.
	 */
	class WP_CLI {

		public static function add_command( string $name, string $class ): void {
		}

		public static function line( string $message = '' ): void {
		}

		public static function success( string $message ): void {
		}

		public static function error( string $message ): void {
		}
	}
}

namespace WP_CLI\Utils {

	/**
	 * WP-CLI's table and format helper.
	 *
	 * @param array<int,array<string,string>> $items  Rows.
	 * @param string[]                        $fields Columns.
	 */
	function format_items( string $format, array $items, array $fields ): void {
	}
}
