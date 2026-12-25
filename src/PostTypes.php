<?php
/**
 * Removes comments and trackbacks support from post types that are off (SPEC §7 F4, §9).
 *
 * @package Performant\DisableComments
 */

namespace Performant\DisableComments;

/**
 * Core only draws the Discussion and Comments boxes, the block editor's Discussion panel and the list's comments
 * column for types with comments support, so removing that support is enough. Runtime only: nothing is stored, so
 * deactivating brings the support back (SPEC §6.8).
 */
final class PostTypes {

	/**
	 * Types that had comments support before this class removed it, for the settings screen.
	 *
	 * @var string[]
	 */
	private static array $stripped = array();

	/**
	 * Add the hooks. Called after post types exist (SPEC §9 Order).
	 */
	public static function register(): void {
		// Priority 999 runs after every core and plugin registration on init.
		add_action( 'init', array( self::class, 'strip_all' ), 999 );
		// A type registered after that point still gets the same check.
		add_action( 'registered_post_type', array( self::class, 'strip_type' ) );
	}

	/**
	 * Remove the hooks.
	 */
	public static function unregister(): void {
		remove_action( 'init', array( self::class, 'strip_all' ), 999 );
		remove_action( 'registered_post_type', array( self::class, 'strip_type' ) );
	}

	/**
	 * Types that supported comments before they were turned off.
	 *
	 * @return string[]
	 */
	public static function stripped(): array {
		return self::$stripped;
	}

	/**
	 * Check every registered post type.
	 */
	public static function strip_all(): void {
		foreach ( get_post_types( array(), 'names' ) as $post_type ) {
			self::strip_type( $post_type );
		}
	}

	/**
	 * Remove comments and trackbacks support from one type, if it is off.
	 *
	 * @param string $post_type Post type slug.
	 */
	public static function strip_type( string $post_type ): void {
		if ( ! Scope::is_off( $post_type ) ) {
			return;
		}
		if ( post_type_supports( $post_type, 'comments' ) ) {
			self::$stripped[] = $post_type;
		}
		remove_post_type_support( $post_type, 'comments' );
		remove_post_type_support( $post_type, 'trackbacks' );
	}
}
