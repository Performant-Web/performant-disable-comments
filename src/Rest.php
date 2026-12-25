<?php
/**
 * The plugin's own REST routes (SPEC §9).
 *
 * @package Performant\DisableComments
 */

namespace Performant\DisableComments;

use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

/**
 * Routes under `performant-disable-comments/v1` for this site's settings and the network setting. They
 * only call Settings and Network. Registered on `rest_api_init`, so pages pay nothing.
 */
final class Rest {

	public const NAMESPACE = 'performant-disable-comments/v1';

	/**
	 * Add the hook.
	 */
	public static function register(): void {
		add_action( 'rest_api_init', array( self::class, 'routes' ) );
	}

	/**
	 * Register the routes.
	 */
	public static function routes(): void {
		register_rest_route(
			self::NAMESPACE,
			'/settings',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( self::class, 'get_settings' ),
					'permission_callback' => array( self::class, 'can_manage_site' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( self::class, 'post_settings' ),
					'permission_callback' => array( self::class, 'can_manage_site' ),
					'args'                => array(
						'scope'     => array( 'validate_callback' => array( self::class, 'valid_scope' ) ),
						'left_on'   => array(
							'type'  => 'array',
							'items' => array( 'type' => 'string' ),
						),
						'keep_data' => array( 'type' => 'boolean' ),
						'own'       => array( 'type' => 'boolean' ),
					),
				),
			)
		);

		if ( ! is_multisite() ) {
			return;
		}
		register_rest_route(
			self::NAMESPACE,
			'/network',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( self::class, 'get_network' ),
					'permission_callback' => array( self::class, 'can_manage_network' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( self::class, 'post_network' ),
					'permission_callback' => array( self::class, 'can_manage_network' ),
					'args'                => array(
						'scope'   => array( 'validate_callback' => array( self::class, 'valid_scope' ) ),
						'left_on' => array(
							'type'  => 'array',
							'items' => array( 'type' => 'string' ),
						),
					),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( self::class, 'delete_network' ),
					'permission_callback' => array( self::class, 'can_manage_network' ),
				),
			)
		);
	}

	/**
	 * Whether the user may change this site's settings.
	 *
	 * @return bool
	 */
	public static function can_manage_site(): bool {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Whether the user may change the network setting.
	 *
	 * @return bool
	 */
	public static function can_manage_network(): bool {
		return current_user_can( 'manage_network_options' );
	}

	/**
	 * `scope` is "all" or a list of strings.
	 *
	 * @param mixed $value The value.
	 * @return bool
	 */
	public static function valid_scope( $value ): bool {
		return 'all' === $value || ( is_array( $value ) && array() === array_filter( $value, static fn( $s ) => ! is_string( $s ) ) );
	}

	/**
	 * This site's settings.
	 *
	 * @return WP_REST_Response
	 */
	public static function get_settings(): WP_REST_Response {
		$settings = Settings::get();
		return new WP_REST_Response(
			array(
				'scope'     => $settings['scope'],
				'left_on'   => $settings['left_on'],
				'keep_data' => $settings['keep_data'],
				'own'       => $settings['own'],
				'status'    => Network::status(),
				'effective' => Settings::effective(),
			)
		);
	}

	/**
	 * Save this site's settings. `own` is applied only after the other keys pass.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function post_settings( WP_REST_Request $request ) {
		$params  = (array) $request->get_json_params();
		$changes = array_intersect_key( $params, array_flip( array( 'scope', 'left_on', 'keep_data' ) ) );
		$saved   = Settings::save( $changes );
		if ( is_wp_error( $saved ) ) {
			return self::error( $saved );
		}
		if ( array_key_exists( 'own', $params ) ) {
			$saved = Network::use_own( (bool) $params['own'] );
			if ( is_wp_error( $saved ) ) {
				return self::error( $saved );
			}
		}
		return self::get_settings();
	}

	/**
	 * The network setting, or null.
	 *
	 * @return WP_REST_Response
	 */
	public static function get_network(): WP_REST_Response {
		return new WP_REST_Response( Network::get() );
	}

	/**
	 * Save the network setting.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function post_network( WP_REST_Request $request ) {
		$saved = Network::save( (array) $request->get_json_params() );
		return is_wp_error( $saved ) ? self::error( $saved ) : self::get_network();
	}

	/**
	 * Remove the network setting.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public static function delete_network() {
		$cleared = Network::clear();
		return is_wp_error( $cleared ) ? self::error( $cleared ) : new WP_REST_Response( null );
	}

	/**
	 * Give an error its HTTP status: 403 for `perfdc_forbidden`, otherwise 400.
	 *
	 * @param WP_Error $error The error.
	 * @return WP_Error
	 */
	private static function error( WP_Error $error ): WP_Error {
		$status = 'perfdc_forbidden' === $error->get_error_code() ? 403 : 400;
		return new WP_Error( $error->get_error_code(), $error->get_error_message(), array( 'status' => $status ) );
	}
}
