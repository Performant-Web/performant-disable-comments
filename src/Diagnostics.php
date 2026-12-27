<?php
/**
 * Copy diagnostics: the plain-text support block (SPEC §7 F10, CORE C8).
 *
 * @package Performant\DisableComments
 */

namespace Performant\DisableComments;

/**
 * Builds the block the user pastes into a support request. Names and versions only; nothing personal,
 * and nothing is sent anywhere. Adds no query beyond options already loaded.
 */
final class Diagnostics {

	/**
	 * Hook the Site Health → Info section (admin only).
	 */
	public static function register(): void {
		if ( is_admin() ) {
			add_filter( 'debug_information', array( self::class, 'debug_information' ) );
		}
	}

	/**
	 * The block, one `Key: value` per line.
	 *
	 * @return string
	 */
	public static function text(): string {
		$lines = array();
		foreach ( self::fields() as $label => $value ) {
			$lines[] = $label . ': ' . $value;
		}
		return implode( "\n", $lines );
	}

	/**
	 * Add the section to Site Health → Info.
	 *
	 * @param array<string,mixed> $info Sections so far.
	 * @return array<string,mixed>
	 */
	public static function debug_information( $info ): array {
		$info   = (array) $info;
		$fields = array();
		foreach ( self::fields() as $label => $value ) {
			$fields[ sanitize_key( $label ) ] = array(
				'label' => $label,
				'value' => $value,
			);
		}
		$info['performant-disable-comments'] = array(
			'label'  => __( 'Performant Disable Comments', 'performant-disable-comments' ),
			'fields' => $fields,
		);
		return $info;
	}

	/**
	 * Label => value, in the order of the block.
	 *
	 * @return array<string,string>
	 */
	private static function fields(): array {
		global $wpdb, $wp_version;
		$settings = Settings::get();
		$server   = isset( $_SERVER['SERVER_SOFTWARE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ) : 'unknown';
		$home     = (array) wp_parse_url( home_url() );
		$fields   = array(
			'WordPress version' => (string) $wp_version,
			'PHP version'       => PHP_VERSION,
			'Database server'   => sanitize_text_field( (string) $wpdb->db_server_info() ),
			'Web server'        => $server,
			'Multisite'         => self::yes( is_multisite() ),
			'Network active'    => self::yes( is_multisite() && Network::network_active() ),
			'Home URL'          => ( $home['scheme'] ?? '' ) . '://' . ( $home['host'] ?? '' ),
			'Plugin version'    => PERFDC_VERSION,
			'scope'             => self::list( $settings['scope'] ),
			'left_on'           => self::list( $settings['left_on'] ),
			'own'               => self::yes( (bool) $settings['own'] ),
			'keep_data'         => self::yes( (bool) $settings['keep_data'] ),
			'Network status'    => Network::status(),
		);
		foreach ( array( Constants::DISCUSSION_PAGE, Constants::COMMENTS_TEMPLATE ) as $name ) {
			$fields[ $name ] = self::constant_state( $name );
		}
		if ( is_multisite() ) {
			$network                 = Network::get();
			$fields['Network value'] = null === $network ? 'none' : 'scope ' . self::list( $network['scope'] ) . '; left_on ' . self::list( $network['left_on'] );
		}
		$fields['Kept post types'] = self::list( Scope::kept_types() );
		$theme                     = wp_get_theme();
		$fields['Theme']           = $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' );
		$fields['Active plugins']  = self::plugins();
		return $fields;
	}

	/**
	 * One constant as text: never the value, only its type when ignored.
	 *
	 * @param string $name Constant name.
	 * @return string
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
	 * Active plugins, name and version, sorted by name.
	 *
	 * @return string
	 */
	private static function plugins(): string {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$all    = get_plugins();
		$active = (array) get_option( 'active_plugins', array() );
		if ( is_multisite() ) {
			$active = array_merge( $active, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
		}
		$names = array();
		foreach ( array_unique( $active ) as $file ) {
			if ( isset( $all[ $file ] ) ) {
				$names[] = $all[ $file ]['Name'] . ' ' . $all[ $file ]['Version'];
			}
		}
		natcasesort( $names );
		return implode( ', ', $names );
	}

	/**
	 * A scalar or list as text.
	 *
	 * @param mixed $value A string or a list of strings.
	 * @return string
	 */
	private static function list( $value ): string {
		return is_array( $value ) ? implode( ', ', array_map( 'strval', $value ) ) : (string) $value;
	}

	/**
	 * Yes or no.
	 *
	 * @param bool $flag The flag.
	 * @return string
	 */
	private static function yes( bool $flag ): string {
		return $flag ? 'yes' : 'no';
	}
}
