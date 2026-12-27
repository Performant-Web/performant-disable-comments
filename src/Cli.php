<?php
/**
 * WP-CLI: `wp performant-disable-comments status` and `set --scope` (SPEC §7 F9, §9).
 *
 * @package Performant\DisableComments
 */

namespace Performant\DisableComments;

use WP_Error;

/**
 * The logic lives in status_rows() and apply_scope(), which tests call without WP-CLI. The command methods only print.
 */
final class Cli {

	/**
	 * One row per post type that has comments support, sorted by slug, with `off` or `on`.
	 *
	 * PostTypes removes comments support from the types that are off, so types it stripped count as supporting them.
	 *
	 * @return array<int,array{post_type:string,comments:string}>
	 */
	public static function status_rows(): array {
		$rows = array();
		foreach ( get_post_types( array(), 'names' ) as $post_type ) {
			if ( ! post_type_supports( $post_type, 'comments' ) && ! in_array( $post_type, PostTypes::stripped(), true ) ) {
				continue;
			}
			$rows[] = array(
				'post_type' => $post_type,
				'comments'  => Scope::is_off( $post_type ) ? 'off' : 'on',
			);
		}
		usort(
			$rows,
			static function ( array $a, array $b ): int {
				return strcmp( $a['post_type'], $b['post_type'] );
			}
		);
		return $rows;
	}

	/**
	 * The two wp-config constants, one line each, in the same words Copy diagnostics uses. Read-only: no flag sets them.
	 *
	 * @return string[]
	 */
	public static function constant_lines(): array {
		return array(
			sprintf( '%s: %s', Constants::DISCUSSION_PAGE, self::constant_state( Constants::DISCUSSION_PAGE ) ),
			sprintf( '%s: %s', Constants::COMMENTS_TEMPLATE, self::constant_state( Constants::COMMENTS_TEMPLATE ) ),
		);
	}

	/**
	 * One constant as text: never its value, only its type when ignored.
	 *
	 * @param string $name Constant name.
	 */
	private static function constant_state( string $name ): string {
		$state = Constants::state( $name );
		if ( 'on' === $state ) {
			return 'true (used)';
		}
		if ( 'ignored' === $state ) {
			return sprintf( 'ignored (%s value, not boolean true)', Constants::value_type( $name ) );
		}
		return 'not defined';
	}

	/**
	 * Set the scope: `all`, or a comma-separated list of post types that are off. Leaves left_on as it is.
	 *
	 * On a site that follows the network setting, the site takes its own setting, as "Use this site's setting" does.
	 *
	 * @param string $scope `all` or a comma-separated list of slugs.
	 * @return true|WP_Error
	 */
	public static function apply_scope( string $scope ) {
		$scope = trim( $scope );
		if ( '' === $scope ) {
			return new WP_Error( 'perfdc_invalid_settings', 'Those settings are not valid. Nothing was changed.' );
		}
		$value = 'all' === $scope ? 'all' : array_map( 'trim', explode( ',', $scope ) );

		$saved = Settings::save( array( 'scope' => $value ) );
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}
		if ( 'following' === Network::status() ) {
			// Network::use_own() checks a user capability, which WP-CLI does not have; the write is the same.
			return Settings::save( array( 'own' => true ) );
		}
		return true;
	}

	/**
	 * Print the scope and, on multisite, whether the site follows the network, then the two constants' state, then one row per post type.
	 *
	 * ## OPTIONS
	 *
	 * [--format=<format>]
	 * : Output format.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - json
	 *   - csv
	 * ---
	 *
	 * @param string[]             $args       Unused positional arguments.
	 * @param array<string,string> $assoc_args Flags.
	 */
	public function status( $args, $assoc_args ): void {
		$effective = Settings::effective();
		$line      = 'all' === $effective['scope']
			? sprintf( 'Scope: all (left on: %s)', implode( ', ', (array) $effective['left_on'] ) )
			: sprintf( 'Scope: %s', implode( ', ', (array) $effective['scope'] ) );
		\WP_CLI::line( $line );

		if ( is_multisite() ) {
			$network = Network::status();
			if ( 'following' === $network ) {
				\WP_CLI::line( 'Following the network setting.' );
			} elseif ( 'own' === $network ) {
				\WP_CLI::line( 'This site uses its own setting.' );
			}
		}

		foreach ( self::constant_lines() as $constant_line ) {
			\WP_CLI::line( $constant_line );
		}

		\WP_CLI\Utils\format_items( $assoc_args['format'] ?? 'table', self::status_rows(), array( 'post_type', 'comments' ) );
	}

	/**
	 * Turn comments off for all post types, or for a list of them.
	 *
	 * ## OPTIONS
	 *
	 * --scope=<scope>
	 * : `all`, or a comma-separated list of post types to turn comments off for.
	 *
	 * ## EXAMPLES
	 *
	 *     wp performant-disable-comments set --scope=page,post
	 *
	 * @param string[]             $args       Unused positional arguments.
	 * @param array<string,string> $assoc_args Flags, including `scope`.
	 */
	public function set( $args, $assoc_args ): void {
		$scope     = (string) $assoc_args['scope'];
		$following = 'following' === Network::status();
		$result    = self::apply_scope( $scope );
		if ( is_wp_error( $result ) ) {
			\WP_CLI::error( $result->get_error_message() );
		}
		if ( $following ) {
			\WP_CLI::line( 'This site now uses its own setting.' );
		}
		\WP_CLI::success( sprintf( 'Comments are off for %s.', $scope ) );
	}
}
