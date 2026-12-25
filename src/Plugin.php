<?php
/**
 * Plugin entry point.
 *
 * @package Performant\DisableComments
 */

namespace Performant\DisableComments;

use Performant\DisableComments\Admin\SettingsScreen;

/**
 * Wires the components together on plugins_loaded. Components are added as they're built (SPEC §9, ROADMAP).
 */
final class Plugin {

	/**
	 * Whether boot() has run.
	 *
	 * @var bool
	 */
	private static bool $booted = false;

	/**
	 * Hook everything up, once.
	 */
	public static function boot(): void {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;

		add_action( 'admin_init', array( Lifecycle::class, 'ensure_option' ) );
		add_action( 'wp_initialize_site', array( Lifecycle::class, 'on_new_site' ), 100 );
		add_action( 'wp_initialize_site', array( Network::class, 'on_new_site' ), 101 );

		add_action( 'init', array( self::class, 'register_surfaces' ), 20 );

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'performant-disable-comments', Cli::class );
		}

		/**
		 * Fires once the plugin has booted.
		 */
		do_action( 'perfdc_loaded' );
	}

	/**
	 * Hook the components that act on post types and reads, after post types exist (SPEC §9 Order).
	 */
	public static function register_surfaces(): void {
		PostTypes::register();
		Closer::register();
		Headers::register();
		AdminScreens::register();
		SettingsScreen::register();
		Diagnostics::register();
		Assets::register();
		Feeds::register();
		RestRoutes::register();
		Rest::register();
		XmlRpc::register();
	}
}
