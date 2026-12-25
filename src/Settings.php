<?php
/**
 * The one stored option (SPEC §9, §13).
 *
 * @package Performant\DisableComments
 */

namespace Performant\DisableComments;

use WP_Error;

/**
 * Reads and validates `perfdc_settings`. Callers check capabilities, not this class.
 */
final class Settings {

	public const OPTION = 'perfdc_settings';

	private const MAX_BYTES = 1024;

	/**
	 * Keys that hold a bool.
	 */
	private const FLAGS = array( 'own', 'keep_data' );

	/**
	 * Default settings: all post types off, `product` left on.
	 *
	 * @return array<string,mixed>
	 */
	public static function defaults(): array {
		return array(
			'scope'     => 'all',
			'left_on'   => array( 'product' ),
			'own'       => false,
			'keep_data' => false,
		);
	}

	/**
	 * The stored value merged over the defaults; unknown keys dropped. Writes nothing.
	 *
	 * @return array<string,mixed>
	 */
	public static function get(): array {
		$defaults = self::defaults();
		$stored   = get_option( self::OPTION, array() );
		if ( ! is_array( $stored ) ) {
			return $defaults;
		}
		return array_merge( $defaults, array_intersect_key( $stored, $defaults ) );
	}

	/**
	 * The scope and left-on lists this site uses: the network copy while the site follows the network
	 * setting, otherwise its own (SPEC §9, §11). Reads the one autoloaded option and core's preloaded
	 * `active_sitewide_plugins`.
	 *
	 * @return array{scope:mixed,left_on:mixed}
	 */
	public static function effective(): array {
		$own = self::get();
		if ( ! is_multisite() || $own['own'] ) {
			return array(
				'scope'   => $own['scope'],
				'left_on' => $own['left_on'],
			);
		}
		$stored  = get_option( self::OPTION, array() );
		$copy    = is_array( $stored ) && isset( $stored['network'] ) && is_array( $stored['network'] ) ? $stored['network'] : null;
		$network = get_site_option( 'active_sitewide_plugins', array() );
		if ( null === $copy || ! isset( $copy['scope'], $copy['left_on'] ) || ! is_array( $network ) || ! isset( $network[ plugin_basename( PERFDC_FILE ) ] ) ) {
			return array(
				'scope'   => $own['scope'],
				'left_on' => $own['left_on'],
			);
		}
		return array(
			'scope'   => $copy['scope'],
			'left_on' => $copy['left_on'],
		);
	}

	/**
	 * Validate a network value: `scope` and `left_on`, on top of the current one.
	 *
	 * @param array<string,mixed>      $value   Proposed keys.
	 * @param array<string,mixed>|null $current The current network value.
	 * @return array{scope:mixed,left_on:string[]}|WP_Error
	 */
	public static function clean_network( array $value, ?array $current ) {
		$base  = $current ?? array(
			'scope'   => 'all',
			'left_on' => array(),
		);
		$new   = array_merge( $base, array_intersect_key( $value, $base ) );
		$scope = $new['scope'];
		if ( 'all' !== $scope ) {
			$scope = self::clean_list( $scope, $base['scope'] );
			if ( null === $scope ) {
				return self::invalid();
			}
		}
		$left_on = self::clean_list( $new['left_on'], $base['left_on'] );
		if ( null === $left_on ) {
			return self::invalid();
		}
		return array(
			'scope'   => $scope,
			'left_on' => $left_on,
		);
	}

	/**
	 * Validate and store changes on top of the current settings.
	 *
	 * @param array<string,mixed> $changes Keys to change.
	 * @return true|WP_Error
	 */
	public static function save( array $changes ) {
		$current = self::get();
		$new     = array_merge( $current, array_intersect_key( $changes, $current ) );

		foreach ( self::FLAGS as $key ) {
			if ( ! is_bool( $new[ $key ] ) ) {
				return self::invalid();
			}
		}

		if ( 'all' !== $new['scope'] ) {
			$scope = self::clean_list( $new['scope'], $current['scope'] );
			if ( null === $scope ) {
				return self::invalid();
			}
			$new['scope'] = $scope;
		}

		$left_on = self::clean_list( $new['left_on'], $current['left_on'] );
		if ( null === $left_on ) {
			return self::invalid();
		}
		$new['left_on'] = $left_on;

		if ( strlen( serialize( $new ) ) > self::MAX_BYTES ) { // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- Measuring the stored size.
			return new WP_Error( 'perfdc_settings_too_large', 'The settings are too large to store.' );
		}

		if ( self::get() !== $new ) {
			// Keep the network copy (written by Network) that get() does not return.
			$stored = get_option( self::OPTION, array() );
			if ( is_array( $stored ) && isset( $stored['network'] ) ) {
				$new['network'] = $stored['network'];
			}
			update_option( self::OPTION, $new, true );
		}
		return true;
	}

	/**
	 * Check a list of slugs. Slugs already stored but not registered right now stay (SPEC §6.5).
	 *
	 * @param mixed           $proposed The proposed list.
	 * @param string[]|string $stored   The list as stored now.
	 * @return string[]|null The cleaned list, or null if invalid.
	 */
	private static function clean_list( $proposed, $stored ): ?array {
		if ( ! is_array( $proposed ) ) {
			return null;
		}
		$stored = is_array( $stored ) ? $stored : array();
		$out    = array();
		foreach ( $proposed as $slug ) {
			if ( ! is_string( $slug ) || sanitize_key( $slug ) !== $slug || '' === $slug ) {
				return null;
			}
			if ( ! post_type_exists( $slug ) && ! in_array( $slug, $stored, true ) ) {
				return null;
			}
			$out[] = $slug;
		}
		foreach ( $stored as $slug ) {
			if ( ! post_type_exists( $slug ) ) {
				$out[] = $slug;
			}
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * The error for a rejected value.
	 *
	 * @return WP_Error
	 */
	private static function invalid(): WP_Error {
		return new WP_Error( 'perfdc_invalid_settings', 'Those settings are not valid. Nothing was changed.' );
	}
}
