<?php
/**
 * The network setting and each site's override (SPEC §9, §7 F8, §11).
 *
 * @package Performant\DisableComments
 */

namespace Performant\DisableComments;

use WP_Error;
use WP_Site;

/**
 * Stores `perfdc_network` and copies it into each following site's own autoloaded option, so pages read one option.
 */
final class Network {

	public const OPTION = 'perfdc_network';

	/**
	 * The network value, or null when none is set.
	 *
	 * @return array{scope:mixed,left_on:string[]}|null
	 */
	public static function get(): ?array {
		$value = get_site_option( self::OPTION, null );
		return is_array( $value ) && isset( $value['scope'], $value['left_on'] ) ? $value : null;
	}

	/**
	 * Store the network setting and copy it to the sites that follow it.
	 *
	 * @param array<string,mixed> $value Keys `scope` and `left_on`.
	 * @return true|WP_Error
	 */
	public static function save( array $value ) {
		if ( ! is_multisite() || ! current_user_can( 'manage_network_options' ) || ! self::network_active() ) {
			return new WP_Error( 'perfdc_forbidden', 'You cannot change the network setting.' );
		}
		$clean = Settings::clean_network( $value, self::get() );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}
		update_site_option( self::OPTION, $clean );
		self::sync( $clean );
		return true;
	}

	/**
	 * Remove the network setting; sites use their own values again.
	 *
	 * @return true|WP_Error
	 */
	public static function clear() {
		if ( ! is_multisite() || ! current_user_can( 'manage_network_options' ) ) {
			return new WP_Error( 'perfdc_forbidden', 'You cannot change the network setting.' );
		}
		delete_site_option( self::OPTION );
		self::sync( null );
		return true;
	}

	/**
	 * Keep this site's own values (true) or follow the network again (false).
	 *
	 * @param bool $own Whether the site uses its own setting.
	 * @return true|WP_Error
	 */
	public static function use_own( bool $own ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return new WP_Error( 'perfdc_forbidden', 'You cannot change this site\'s settings.' );
		}
		$saved = Settings::save( array( 'own' => $own ) );
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}
		if ( ! $own ) {
			if ( self::write_copy( self::get() ) ) {
				Settings::clear_page_caches();
			}
		}
		return true;
	}

	/**
	 * `none`, `following` or `own`.
	 *
	 * @return string
	 */
	public static function status(): string {
		if ( ! is_multisite() || ! self::network_active() || null === self::get() ) {
			return 'none';
		}
		return Settings::get()['own'] ? 'own' : 'following';
	}

	/**
	 * A site created while the plugin is network-active follows the network value.
	 *
	 * @param WP_Site $site The new site.
	 */
	public static function on_new_site( WP_Site $site ): void {
		if ( ! self::network_active() ) {
			return;
		}
		switch_to_blog( (int) $site->blog_id );
		self::write_copy( self::get() );
		restore_current_blog();
	}

	/**
	 * Whether the plugin is network-active.
	 *
	 * @return bool
	 */
	public static function network_active(): bool {
		$active = get_site_option( 'active_sitewide_plugins', array() );
		return is_array( $active ) && isset( $active[ plugin_basename( PERFDC_FILE ) ] );
	}

	/**
	 * Copy the value into every site that does not use its own, 100 sites at a time.
	 *
	 * @param array<string,mixed>|null $value The network value, or null to remove the copies.
	 */
	private static function sync( ?array $value ): void {
		$offset = 0;
		$more   = true;
		while ( $more ) {
			$ids = get_sites(
				array(
					'fields'  => 'ids',
					'number'  => 100,
					'offset'  => $offset,
					'orderby' => 'id',
					'order'   => 'ASC',
				)
			);
			foreach ( $ids as $id ) {
				switch_to_blog( (int) $id );
				if ( self::write_copy( $value ) ) {
					Settings::clear_page_caches();
				}
				restore_current_blog();
			}
			$offset += 100;
			$more    = 100 === count( $ids );
		}
	}

	/**
	 * On the current site: set or remove the `network` copy, unless the site uses its own.
	 *
	 * @param array<string,mixed>|null $value The network value, or null to remove.
	 * @return bool True when the stored option changed.
	 */
	private static function write_copy( ?array $value ): bool {
		$stored = get_option( Settings::OPTION, false );
		$stored = is_array( $stored ) ? $stored : Settings::defaults();
		if ( ! empty( $stored['own'] ) ) {
			return false;
		}
		$before = $stored;
		if ( null === $value ) {
			unset( $stored['network'] );
		} else {
			$stored['network'] = $value;
		}
		if ( $before === $stored ) {
			return false;
		}
		update_option( Settings::OPTION, $stored, true );
		return true;
	}
}
