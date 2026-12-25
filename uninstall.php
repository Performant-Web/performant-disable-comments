<?php
/**
 * Uninstall: delete the plugin's two options, unless "keep data" is ticked (SPEC §14).
 * Comments, comment meta and the posts' comment fields are never touched (SPEC §6.3).
 *
 * @package Performant\DisableComments
 */

// This file must parse on old PHP, as the bootstrap does: no PHP 8 syntax here.
// The autoloader is not loaded at uninstall: no plugin class, and no named function, so including
// the file twice (the tests do) cannot redeclare anything.

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/*
 * Whether this site's stored settings ask to keep the data.
 *
 * @return bool
 */
$perfdc_keeps_data = static function () {
	$stored = get_option( 'perfdc_settings', array() );
	return is_array( $stored ) && isset( $stored['keep_data'] ) && true === $stored['keep_data'];
};

// Delete this site's option unless it keeps its data.
$perfdc_clean_site = static function () use ( $perfdc_keeps_data ) {
	if ( ! $perfdc_keeps_data() ) {
		delete_option( 'perfdc_settings' );
	}
};

if ( ! is_multisite() ) {
	$perfdc_clean_site();
	return;
}

// The main site's "keep data" also keeps the network setting.
switch_to_blog( get_main_site_id() );
$perfdc_keep_network = $perfdc_keeps_data();
restore_current_blog();

$perfdc_offset = 0;
do {
	$perfdc_ids = get_sites(
		array(
			'fields'  => 'ids',
			'number'  => 100,
			'offset'  => $perfdc_offset,
			'orderby' => 'id',
			'order'   => 'ASC',
		)
	);
	foreach ( $perfdc_ids as $perfdc_id ) {
		switch_to_blog( (int) $perfdc_id );
		$perfdc_clean_site();
		restore_current_blog();
	}
	$perfdc_offset += 100;
	$perfdc_more    = 100 === count( $perfdc_ids );
} while ( $perfdc_more );

if ( ! $perfdc_keep_network ) {
	delete_site_option( 'perfdc_network' );
}
