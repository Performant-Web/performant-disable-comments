<?php
/**
 * XML-RPC comment and pingback methods (SPEC §7 F7, §9).
 *
 * @package Performant\DisableComments
 */

namespace Performant\DisableComments;

/**
 * Removes core's comment and pingback methods whenever comments are off for anything. A removed method answers
 * core's "requested method does not exist" fault. Runtime only.
 */
final class XmlRpc {

	/**
	 * Methods removed (checked against wp_xmlrpc_server, SPEC §15.2).
	 */
	private const METHODS = array(
		'wp.newComment',
		'wp.getComments',
		'wp.getComment',
		'wp.editComment',
		'wp.deleteComment',
		'wp.getCommentStatusList',
		'wp.getCommentCount',
		'pingback.ping',
		'pingback.extensions.getPingbacks',
	);

	/**
	 * Add the hooks.
	 */
	public static function register(): void {
		add_filter( 'xmlrpc_methods', array( self::class, 'remove_methods' ) );
	}

	/**
	 * Remove the hooks.
	 */
	public static function unregister(): void {
		remove_filter( 'xmlrpc_methods', array( self::class, 'remove_methods' ) );
	}

	/**
	 * Take the comment and pingback methods out of the list.
	 *
	 * @param array<string, mixed> $methods Method name => callback.
	 * @return array<string, mixed>
	 */
	public static function remove_methods( $methods ) {
		if ( ! Scope::any_off() ) {
			return $methods;
		}
		return array_diff_key( $methods, array_flip( self::METHODS ) );
	}
}
