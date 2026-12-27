<?php
/**
 * Removes the admin surfaces of comments when no post type keeps them (SPEC §7 F4, §9).
 *
 * @package Performant\DisableComments
 */

namespace Performant\DisableComments;

use WP_Admin_Bar;

/**
 * Menus, the admin-bar item and the direct addresses go only when no type keeps comments. Otherwise the
 * dashboard's recent comments are limited to the kept types. Runtime only: nothing is stored.
 */
final class AdminScreens {

	/**
	 * Admin screens that redirect to the dashboard when no type keeps comments.
	 *
	 * @var string[]
	 */
	private const ADDRESSES = array( 'edit-comments.php', 'comment.php', 'options-discussion.php' );

	/**
	 * Add the hooks. Admin and admin-bar hooks only; they run late so other plugins' items exist first.
	 */
	public static function register(): void {
		add_action( 'admin_menu', array( self::class, 'remove_menus' ), 999 );
		add_action( 'admin_bar_menu', array( self::class, 'remove_admin_bar_item' ), 999 );
		add_action( 'load-index.php', array( self::class, 'limit_dashboard_comments' ) );
		foreach ( self::ADDRESSES as $address ) {
			add_action( "load-{$address}", array( self::class, 'redirect' ) );
		}
	}

	/**
	 * Remove the hooks.
	 */
	public static function unregister(): void {
		remove_action( 'admin_menu', array( self::class, 'remove_menus' ), 999 );
		remove_action( 'admin_bar_menu', array( self::class, 'remove_admin_bar_item' ), 999 );
		remove_action( 'load-index.php', array( self::class, 'limit_dashboard_comments' ) );
		remove_action( 'pre_get_comments', array( self::class, 'limit_comment_query' ) );
		foreach ( self::ADDRESSES as $address ) {
			remove_action( "load-{$address}", array( self::class, 'redirect' ) );
		}
	}

	/**
	 * Remove the Comments menu and Settings → Discussion.
	 */
	public static function remove_menus(): void {
		if ( ! Scope::none_kept() ) {
			return;
		}
		remove_menu_page( 'edit-comments.php' );
		if ( ! Constants::keep_discussion_page() ) {
			remove_submenu_page( 'options-general.php', 'options-discussion.php' );
		}
	}

	/**
	 * Remove the admin-bar comments item.
	 *
	 * @param WP_Admin_Bar $wp_admin_bar The admin bar.
	 */
	public static function remove_admin_bar_item( $wp_admin_bar ): void {
		if ( Scope::none_kept() ) {
			$wp_admin_bar->remove_node( 'comments' );
		}
	}

	/**
	 * On the dashboard only, limit comment queries. Core has no filter for the Activity widget's list, and the
	 * dashboard runs no other comment query, so the limit is added for that one request.
	 */
	public static function limit_dashboard_comments(): void {
		add_action( 'pre_get_comments', array( self::class, 'limit_comment_query' ) );
	}

	/**
	 * Empty the recent comments, or limit them to the kept types.
	 *
	 * @param \WP_Comment_Query $query The query about to run.
	 */
	public static function limit_comment_query( $query ): void {
		if ( Scope::none_kept() ) {
			// No post has ID 0, so the list is empty and core prints no section.
			$query->query_vars['post__in'] = array( 0 );
		} else {
			$query->query_vars['post_type'] = Scope::kept_types();
		}
	}

	/**
	 * Send everyone to the dashboard from the removed screens.
	 */
	public static function redirect(): void {
		if ( ! Scope::none_kept() ) {
			return;
		}
		// PERFDC_KEEP_DISCUSSION_PAGE: the Discussion screen stays (SPEC §7 F11).
		if ( 'load-options-discussion.php' === current_action() && Constants::keep_discussion_page() ) {
			return;
		}
		if ( wp_safe_redirect( admin_url(), 302 ) ) {
			exit;
		}
	}
}
