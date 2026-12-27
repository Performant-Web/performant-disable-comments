<?php
/**
 * Reads the two wp-config constants (SPEC §7 F11, §9).
 *
 * @package Performant\DisableComments
 */

namespace Performant\DisableComments;

/**
 * A constant counts only when it is boolean true. Any other defined value is ignored, never guessed at.
 * Reads `defined()` and `constant()` only: no query, no hooks, nothing stored.
 */
final class Constants {

	public const DISCUSSION_PAGE   = 'PERFDC_KEEP_DISCUSSION_PAGE';
	public const COMMENTS_TEMPLATE = 'PERFDC_KEEP_COMMENTS_TEMPLATE';

	/**
	 * Test values by constant name; null reads the real constants.
	 *
	 * @var array<string, mixed>|null
	 */
	private static $override = null;

	/**
	 * Replace the real constants with a map of name => value. A missing key means "not defined"; null clears it.
	 * A PHP constant can't be undefined within one process, so tests need this.
	 *
	 * @internal Tests only.
	 *
	 * @param array<string, mixed>|null $values Name => value map, or null.
	 */
	public static function override( ?array $values ): void {
		self::$override = $values;
	}

	/**
	 * State of one constant: 'unset', 'on' (defined and true) or 'ignored' (defined as anything else).
	 *
	 * @param string $name Constant name.
	 */
	public static function state( string $name ): string {
		if ( ! in_array( $name, array( self::DISCUSSION_PAGE, self::COMMENTS_TEMPLATE ), true ) ) {
			return 'unset';
		}
		if ( null !== self::$override ) {
			if ( ! array_key_exists( $name, self::$override ) ) {
				return 'unset';
			}
			return true === self::$override[ $name ] ? 'on' : 'ignored';
		}
		if ( ! defined( $name ) ) {
			return 'unset';
		}
		return true === constant( $name ) ? 'on' : 'ignored';
	}

	/**
	 * PHP type of a defined constant (for diagnostics; the value itself is never exposed).
	 *
	 * @param string $name Constant name.
	 */
	public static function value_type( string $name ): string {
		if ( 'ignored' !== self::state( $name ) ) {
			return 'none';
		}
		return gettype( null !== self::$override ? self::$override[ $name ] : constant( $name ) );
	}

	/**
	 * Whether Settings → Discussion stays when no type keeps comments.
	 */
	public static function keep_discussion_page(): bool {
		return 'on' === self::state( self::DISCUSSION_PAGE );
	}

	/**
	 * Whether the comments template stays (used by Closer, a separate issue).
	 */
	public static function keep_comments_template(): bool {
		return 'on' === self::state( self::COMMENTS_TEMPLATE );
	}
}
