<?php
/**
 * Removes the X-Pingback header (SPEC §7 F2, §8.4).
 *
 * @package Performant\DisableComments
 */

namespace Performant\DisableComments;

/**
 * One site-wide rule: when anything is off, the pingback method is gone, so it is not advertised.
 */
final class Headers {

	/**
	 * Add the filter.
	 */
	public static function register(): void {
		add_filter( 'wp_headers', array( self::class, 'filter' ), 20 );
	}

	/**
	 * Remove the filter.
	 */
	public static function unregister(): void {
		remove_filter( 'wp_headers', array( self::class, 'filter' ), 20 );
	}

	/**
	 * Drop X-Pingback.
	 *
	 * @param array<string,string> $headers Response headers.
	 * @return array<string,string>
	 */
	public static function filter( $headers ) {
		if ( Scope::any_off() ) {
			unset( $headers['X-Pingback'] );
		}
		return $headers;
	}
}
