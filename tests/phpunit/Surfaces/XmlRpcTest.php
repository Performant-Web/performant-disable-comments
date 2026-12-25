<?php
/**
 * XmlRpc: comment and pingback methods.
 *
 * @package Performant\DisableComments
 */

namespace Performant\DisableComments\Tests\Surfaces;

use IXR_Error;
use Performant\DisableComments\Settings;
use Performant\DisableComments\XmlRpc;
use WP_UnitTestCase;
use wp_xmlrpc_server;

/**
 * Covers XmlRpc (SPEC §7 F7, flow 4).
 */
class XmlRpcTest extends WP_UnitTestCase {

	private const REMOVED = array(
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

	public function set_up() {
		parent::set_up();
		delete_option( Settings::OPTION );
		XmlRpc::register();
	}

	public function tear_down() {
		XmlRpc::unregister();
		parent::tear_down();
	}

	public function test_methods_are_removed_by_default() {
		$server = new wp_xmlrpc_server();
		foreach ( self::REMOVED as $method ) {
			$this->assertArrayNotHasKey( $method, $server->methods, $method );
		}
		// Core hands the filtered list to the dispatcher only when it serves a request; do the same.
		$server->callbacks = $server->methods;
		$listed            = $server->listMethods( array() );
		$this->assertSame( array(), array_intersect( self::REMOVED, $listed ) );
		$this->assertNotEmpty( $listed );
	}

	public function test_pingback_ping_is_a_fault() {
		$server = new wp_xmlrpc_server();
		$result = $server->call( 'pingback.ping', array( 'http://example.org/a', 'http://example.org/b' ) );
		$this->assertInstanceOf( IXR_Error::class, $result );
		$this->assertSame( -32601, $result->code );
	}

	public function test_methods_stay_when_nothing_is_off() {
		Settings::save( array( 'scope' => array() ) );
		$server = new wp_xmlrpc_server();
		foreach ( self::REMOVED as $method ) {
			$this->assertArrayHasKey( $method, $server->methods, $method );
		}
	}
}
