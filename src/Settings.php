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
