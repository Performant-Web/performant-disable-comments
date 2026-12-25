<?php
/**
 * Plugin Name:       Performant Disable Comments
 * Description:       Turn comments and pingbacks off everywhere or by post type, and hide their screens. Never deletes a comment; turn the plugin off and they come back.
 * Version:           0.1.0
 * Requires at least: 6.8
 * Requires PHP:      8.0
 * Author:            Performant
 * Author URI:        https://performantweb.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       performant-disable-comments
 *
 * @package Performant\DisableComments
 */

// This file must parse on old PHP so the requirement check can run: no PHP 8 syntax here.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PERFDC_VERSION', '0.1.0' );
define( 'PERFDC_FILE', __FILE__ );
define( 'PERFDC_DIR', __DIR__ );

require_once __DIR__ . '/src/Requirements.php';

if ( ! Performant\DisableComments\Requirements::are_met( PHP_VERSION, get_bloginfo( 'version' ) ) ) {
	// The message is translated at display time (translations can't load this early), on the Plugins screen only.
	add_action( 'admin_notices', array( 'Performant\\DisableComments\\Requirements', 'render_notice' ) );
	return;
}

require_once __DIR__ . '/src/Autoloader.php';
Performant\DisableComments\Autoloader::register( __DIR__ . '/src' );

register_activation_hook( __FILE__, array( Performant\DisableComments\Lifecycle::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( Performant\DisableComments\Lifecycle::class, 'deactivate' ) );

add_action( 'plugins_loaded', array( Performant\DisableComments\Plugin::class, 'boot' ) );
