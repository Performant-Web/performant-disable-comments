<?php
/**
 * Activation and deactivation (SPEC §14).
 *
 * @package Performant\DisableComments
 */

namespace Performant\DisableComments;

use WP_Site;

/**
 * Activation writes the default option once; deactivation changes nothing.
 */
final class Lifecycle {

	/**
	 * Add the default option on this site, or on every site for a network activation.
	 *
	 * @param bool $network_wide Whether activated for the whole network.
	 */
	public static function activate( bool $network_wide = false ): void {
		if ( ! $network_wide || ! is_multisite() ) {
			self::add_default();
			return;
		}
		$offset = 0;
		$more   = true;
		while ( $more ) {
			$ids = get_sites(
				array(
					'fields' => 'ids',
					'number' => 100,
					'offset' => $offset,
				)
			);
			foreach ( $ids as $id ) {
				switch_to_blog( (int) $id );
				self::add_default();
				restore_current_blog();
			}
			$offset += 100;
			$more    = 100 === count( $ids );
		}
	}

	/**
	 * Deactivation keeps everything (SPEC §6.8): no writes, no events.
	 */
	public static function deactivate(): void {
	}

	/**
	 * Admin requests only: put back a missing option so front-end pages never miss it.
	 */
	public static function ensure_option(): void {
		self::add_default();
	}

	/**
	 * A site created while the plugin is network-active gets the option.
	 *
	 * @param WP_Site $site The new site.
	 */
	public static function on_new_site( WP_Site $site ): void {
		if ( ! function_exists( 'is_plugin_active_for_network' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		if ( ! is_plugin_active_for_network( plugin_basename( PERFDC_FILE ) ) ) {
			return;
		}
		switch_to_blog( (int) $site->blog_id );
		self::add_default();
		restore_current_blog();
	}

	/**
	 * Add the defaults, autoloaded, unless an option exists.
	 */
	private static function add_default(): void {
		add_option( Settings::OPTION, Settings::defaults(), '', true );
	}
}
