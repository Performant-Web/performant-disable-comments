<?php
/**
 * Headers: no X-Pingback.
 *
 * @package Performant\DisableComments
 */

namespace Performant\DisableComments\Tests\Surfaces;

use Performant\DisableComments\Headers;
use Performant\DisableComments\Settings;
use Performant\DisableComments\Tests\Lab\FrontRequest;
use WP_UnitTestCase;

/**
 * Covers Headers (SPEC §8.4).
 */
class HeadersTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		delete_option( Settings::OPTION );
		Headers::register();
		// Core adds X-Pingback itself in wp_headers' source; make sure it is there to be removed.
		add_filter(
			'wp_headers',
			static function ( $h ) {
				$h['X-Pingback'] = 'http://example.org/xmlrpc.php';
				return $h;
			},
			10
		);
	}

	public function test_defaults_have_no_x_pingback() {
		$id  = self::factory()->post->create();
		$res = FrontRequest::get( get_permalink( $id ) );

		$this->assertArrayNotHasKey( 'X-Pingback', $res['headers'] );
	}

	public function test_empty_scope_keeps_x_pingback() {
		Settings::save( array( 'scope' => array() ) );
		$id  = self::factory()->post->create();
		$res = FrontRequest::get( get_permalink( $id ) );

		$this->assertArrayHasKey( 'X-Pingback', $res['headers'] );
	}
}
