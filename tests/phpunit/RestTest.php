<?php
/**
 * Rest: the plugin's settings routes.
 *
 * @package Performant\DisableComments
 */

namespace Performant\DisableComments\Tests;

use Performant\DisableComments\Network;
use Performant\DisableComments\Scope;
use Performant\DisableComments\Settings;
use WP_REST_Request;
use WP_UnitTestCase;

/**
 * Covers Rest (SPEC §9, §8 flows 2, 7, 8).
 */
class RestTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		delete_option( Settings::OPTION );
		do_action( 'rest_api_init' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook.
	}

	/**
	 * Run a request as a user.
	 *
	 * @param string              $method Method.
	 * @param string              $route  Route.
	 * @param array<string,mixed> $body   JSON body.
	 * @return \WP_REST_Response
	 */
	private function call( string $method, string $route, array $body = array() ) {
		$request = new WP_REST_Request( $method, '/performant-disable-comments/v1' . $route );
		if ( $body ) {
			$request->set_header( 'content-type', 'application/json' );
			$request->set_body( wp_json_encode( $body ) );
		}
		return rest_do_request( $request );
	}

	private function as_role( string $role ): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );
	}

	public function test_get_defaults(): void {
		$this->as_role( 'administrator' );
		$res = $this->call( 'GET', '/settings' );
		$this->assertSame( 200, $res->get_status() );
		$data = $res->get_data();
		$this->assertSame( 'all', $data['scope'] );
		$this->assertSame( array( 'product' ), $data['left_on'] );
		$this->assertSame( 'none', $data['status'] );
	}

	public function test_post_scope_is_stored(): void {
		$this->as_role( 'administrator' );
		$res = $this->call( 'POST', '/settings', array( 'scope' => array( 'page' ) ) );
		$this->assertSame( 200, $res->get_status() );
		$this->assertSame( array( 'page' ), $res->get_data()['scope'] );
		$this->assertTrue( Scope::is_off( 'page' ) );
		$this->assertFalse( Scope::is_off( 'post' ) );
	}

	public function test_invalid_slug_changes_nothing(): void {
		$this->as_role( 'administrator' );
		update_option( Settings::OPTION, Settings::defaults() );
		$before = serialize( get_option( Settings::OPTION ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
		$res    = $this->call(
			'POST',
			'/settings',
			array(
				'scope' => array( 'nope_type' ),
				'own'   => true,
			)
		);
		$this->assertSame( 400, $res->get_status() );
		$this->assertSame( 'perfdc_invalid_settings', $res->get_data()['code'] );
		$this->assertSame( $before, serialize( get_option( Settings::OPTION ) ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
	}

	public function test_wrong_type_is_a_schema_error(): void {
		$this->as_role( 'administrator' );
		$res = $this->call( 'POST', '/settings', array( 'keep_data' => 'maybe' ) );
		$this->assertSame( 400, $res->get_status() );
		$this->assertSame( 'rest_invalid_param', $res->get_data()['code'] );
	}

	public function test_editor_and_signed_out_are_refused(): void {
		$this->as_role( 'editor' );
		$this->assertSame( 403, $this->call( 'GET', '/settings' )->get_status() );
		wp_set_current_user( 0 );
		$this->assertSame( 401, $this->call( 'GET', '/settings' )->get_status() );
		$this->assertSame( 401, $this->call( 'POST', '/settings', array( 'scope' => 'all' ) )->get_status() );
	}

	/**
	 * The network routes, on multisite only.
	 *
	 * @group ms-required
	 */
	public function test_network_routes(): void {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Multisite only.' );
		}
		update_site_option( 'active_sitewide_plugins', array( plugin_basename( PERFDC_FILE ) => time() ) );
		delete_site_option( Network::OPTION );
		$this->as_role( 'administrator' );
		$this->assertSame( 403, $this->call( 'GET', '/network' )->get_status() );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		grant_super_admin( get_current_user_id() );
		$res = $this->call( 'GET', '/network' );
		$this->assertSame( 200, $res->get_status() );
		$this->assertNull( $res->get_data() );

		$res = $this->call(
			'POST',
			'/network',
			array(
				'scope'   => array( 'page' ),
				'left_on' => array(),
			)
		);
		$this->assertSame( 200, $res->get_status() );
		$this->assertSame( array( 'page' ), $res->get_data()['scope'] );
		$this->assertSame( 200, $this->call( 'DELETE', '/network' )->get_status() );
		$this->assertNull( Network::get() );
	}

	/**
	 * A site administrator and a signed-out user may not change or clear the network setting (multisite only).
	 *
	 * @group ms-required
	 */
	public function test_network_post_and_delete_are_refused(): void {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Multisite only; runs in the multisite pass.' );
		}
		update_site_option( 'active_sitewide_plugins', array( plugin_basename( PERFDC_FILE ) => time() ) );
		delete_site_option( Network::OPTION );

		$super = self::factory()->user->create( array( 'role' => 'administrator' ) );
		grant_super_admin( $super );
		wp_set_current_user( $super );
		$this->assertSame( 200, $this->call( 'POST', '/network', array( 'scope' => array( 'page' ) ) )->get_status() );
		$stored = Network::get();

		$this->as_role( 'administrator' );
		$this->assertSame( 403, $this->call( 'POST', '/network', array( 'scope' => array( 'post' ) ) )->get_status() );
		$this->assertSame( 403, $this->call( 'DELETE', '/network' )->get_status() );
		$this->assertSame( $stored, Network::get() );

		wp_set_current_user( 0 );
		$this->assertSame( 401, $this->call( 'POST', '/network', array( 'scope' => array( 'post' ) ) )->get_status() );
		$this->assertSame( 401, $this->call( 'DELETE', '/network' )->get_status() );
		$this->assertSame( $stored, Network::get() );
	}

	/**
	 * Cookie sessions must send a valid REST nonce to change settings. Sets the session the way core does when
	 * a logged-in cookie validates, then runs the server's own authentication gate.
	 *
	 * The caller logs the user in first, because a nonce belongs to the user it was created for.
	 *
	 * @param string|null $nonce The X-WP-Nonce header, or null for none.
	 * @return mixed True or null when the session is accepted, WP_Error when refused.
	 */
	private function cookie_session( ?string $nonce ) {
		$GLOBALS['wp_rest_auth_cookie'] = true; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Core's flag, set the way core sets it.
		if ( null === $nonce ) {
			unset( $_SERVER['HTTP_X_WP_NONCE'] );
		} else {
			$_SERVER['HTTP_X_WP_NONCE'] = $nonce; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Test input.
		}
		return rest_get_server()->check_authentication();
	}

	public function tear_down() {
		unset( $_SERVER['HTTP_X_WP_NONCE'], $GLOBALS['wp_rest_auth_cookie'] );
		parent::tear_down();
	}

	public function test_settings_post_with_valid_nonce_is_accepted(): void {
		$this->as_role( 'administrator' );
		$auth = $this->cookie_session( wp_create_nonce( 'wp_rest' ) );
		$this->assertFalse( is_wp_error( $auth ) );
		$this->assertSame( 200, $this->call( 'POST', '/settings', array( 'scope' => array( 'page' ) ) )->get_status() );
	}

	public function test_settings_post_without_nonce_is_refused_as_signed_out(): void {
		$this->as_role( 'administrator' );
		$auth = $this->cookie_session( null );
		$this->assertFalse( is_wp_error( $auth ) );
		$this->assertSame( 0, get_current_user_id() );
		$before = serialize( get_option( Settings::OPTION ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
		$this->assertSame( 401, $this->call( 'POST', '/settings', array( 'scope' => array( 'page' ) ) )->get_status() );
		$this->assertSame( $before, serialize( get_option( Settings::OPTION ) ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
	}

	public function test_settings_post_with_wrong_nonce_is_refused_with_403(): void {
		$this->as_role( 'administrator' );
		$auth = $this->cookie_session( 'not-a-nonce' );
		$this->assertTrue( is_wp_error( $auth ) );
		$this->assertSame( 'rest_cookie_invalid_nonce', $auth->get_error_code() );
		$this->assertSame( 403, $auth->get_error_data()['status'] );
		// The server stops at the authentication gate, so the route never runs and the stored scope stays as it was.
		$this->assertSame( 'all', Settings::get()['scope'] );
	}
}
