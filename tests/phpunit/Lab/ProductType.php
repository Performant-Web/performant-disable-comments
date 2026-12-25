<?php
/**
 * Lab: a product post type for sites without WooCommerce.
 *
 * @package Performant\DisableComments
 */

namespace Performant\DisableComments\Tests\Lab;

/**
 * Registers a minimal `product` type when WooCommerce is not loaded.
 */
class ProductType {

	/**
	 * Whether this class registered the type.
	 *
	 * @var bool
	 */
	private static $registered = false;

	/**
	 * Register `product` with comments support, unless WooCommerce does.
	 */
	public static function register(): void {
		if ( class_exists( 'WooCommerce' ) || post_type_exists( 'product' ) ) {
			return;
		}
		register_post_type(
			'product',
			array(
				'public'   => true,
				'supports' => array( 'title', 'editor', 'comments' ),
			)
		);
		self::$registered = true;
	}

	/**
	 * Undo register().
	 */
	public static function unregister(): void {
		if ( self::$registered ) {
			unregister_post_type( 'product' );
			self::$registered = false;
		}
	}
}
