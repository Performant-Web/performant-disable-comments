<?php
/**
 * Test-only: the leftover scan of QUALITY §3.1 for tests/e2e/org/lifecycle.spec.ts. Run with
 * `wp eval-file <this file>`, with the plugin inactive or uninstalled: it uses no plugin code.
 *
 * Prints a JSON list of what still carries our prefix, each as `<where>:<name>`: options and network
 * options, user and post meta keys, cron hooks on any site, Action Scheduler groups, tables, and an
 * uploads folder.
 *
 * @package Performant\DisableComments
 */

// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.NamingConventions.PrefixAllGlobals -- a test-only scan.

global $wpdb;
$perfdc_like  = '%' . $wpdb->esc_like( 'perfdc' ) . '%';
$perfdc_found = array();
$perfdc_scan  = static function ( string $where, string $sql ) use ( $wpdb, &$perfdc_found ) {
	foreach ( (array) $wpdb->get_col( $sql ) as $name ) {
		$perfdc_found[] = $where . ':' . $name;
	}
};

$perfdc_sites = is_multisite() ? get_sites(
	array(
		'fields' => 'ids',
		'number' => 0,
	)
) : array( get_current_blog_id() );
foreach ( $perfdc_sites as $perfdc_site ) {
	if ( is_multisite() ) {
		switch_to_blog( (int) $perfdc_site );
	}
	$perfdc_scan( 'option', $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $perfdc_like ) );
	$perfdc_scan( 'postmeta', $wpdb->prepare( "SELECT DISTINCT meta_key FROM {$wpdb->postmeta} WHERE meta_key LIKE %s", $perfdc_like ) );
	wp_cache_delete( 'cron', 'options' );
	foreach ( (array) _get_cron_array() as $perfdc_hooks ) {
		foreach ( array_keys( (array) $perfdc_hooks ) as $perfdc_hook ) {
			if ( false !== strpos( (string) $perfdc_hook, 'perfdc' ) ) {
				$perfdc_found[] = 'cron:' . $perfdc_hook;
			}
		}
	}
	// Tables named with this site's prefix: the database also holds other installs' (Plugin Check's `wp_pc_`).
	$perfdc_scan( 'table', $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->prefix . 'perfdc' ) . '%' ) );
	$perfdc_groups = $wpdb->prefix . 'actionscheduler_groups';
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $perfdc_groups ) ) ) ) {
		$perfdc_scan( 'actionscheduler_group', $wpdb->prepare( "SELECT slug FROM {$perfdc_groups} WHERE slug LIKE %s", $perfdc_like ) );
	}
	if ( is_multisite() ) {
		restore_current_blog();
	}
}
if ( is_multisite() ) {
	$perfdc_scan( 'sitemeta', $wpdb->prepare( "SELECT DISTINCT meta_key FROM {$wpdb->sitemeta} WHERE meta_key LIKE %s", $perfdc_like ) );
}
$perfdc_scan( 'usermeta', $wpdb->prepare( "SELECT DISTINCT meta_key FROM {$wpdb->usermeta} WHERE meta_key LIKE %s", $perfdc_like ) );
foreach ( (array) glob( wp_upload_dir( null, false )['basedir'] . '/*perfdc*' ) as $perfdc_path ) {
	$perfdc_found[] = 'uploads:' . basename( (string) $perfdc_path );
}

$perfdc_found = array_values( array_unique( $perfdc_found ) );
sort( $perfdc_found );
echo wp_json_encode( $perfdc_found );
