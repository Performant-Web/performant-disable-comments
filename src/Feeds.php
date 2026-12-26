<?php
/**
 * Comment feed links and comment feed requests (SPEC §7 F5, §9).
 *
 * @package Performant\DisableComments
 */

namespace Performant\DisableComments;

/**
 * Comment feeds of off posts, and the site-wide comment feed when no type keeps comments, answer 404 and are
 * not linked. Otherwise the site-wide feed lists only comments of kept types. Runtime only.
 */
final class Feeds {

	/**
	 * Add the hooks.
	 */
	public static function register(): void {
		add_filter( 'feed_links_show_comments_feed', array( self::class, 'show_site_link' ) );
		add_filter( 'feed_links_extra_show_post_comments_feed', array( self::class, 'show_post_link' ) );
		add_filter( 'post_comments_feed_link', array( self::class, 'post_feed_link' ) );
		add_action( 'template_redirect', array( self::class, 'maybe_404' ), 1 );
		add_filter( 'comment_feed_where', array( self::class, 'limit_site_feed' ), 10, 2 );
	}

	/**
	 * Remove the hooks.
	 */
	public static function unregister(): void {
		remove_filter( 'feed_links_show_comments_feed', array( self::class, 'show_site_link' ) );
		remove_filter( 'feed_links_extra_show_post_comments_feed', array( self::class, 'show_post_link' ) );
		remove_filter( 'post_comments_feed_link', array( self::class, 'post_feed_link' ) );
		remove_action( 'template_redirect', array( self::class, 'maybe_404' ), 1 );
		remove_filter( 'comment_feed_where', array( self::class, 'limit_site_feed' ), 10 );
	}

	/**
	 * Show the site comment feed link unless no type keeps comments.
	 *
	 * @param bool $show Whether core would show it.
	 * @return bool
	 */
	public static function show_site_link( $show ) {
		return Scope::none_kept() ? false : $show;
	}

	/**
	 * Show the post's comment feed link unless the viewed post is off.
	 *
	 * @param bool $show Whether core would show it.
	 * @return bool
	 */
	public static function show_post_link( $show ) {
		return self::viewing_off_post() ? false : $show;
	}

	/**
	 * Blank the comment feed address of an off post.
	 *
	 * @param string $link Feed URL.
	 * @return string
	 */
	public static function post_feed_link( $link ) {
		$post = get_post();
		return $post && Scope::is_post_off( $post ) ? '' : $link;
	}

	/**
	 * Answer 404 to a comment feed that is off.
	 */
	public static function maybe_404(): void {
		global $wp_query;

		if ( ! is_comment_feed() ) {
			return;
		}
		if ( ! self::off_comment_feed() ) {
			return;
		}
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
		// Core would guess a post for this 404 and redirect to its comment feed, which is off too.
		add_filter( 'do_redirect_guess_404_permalink', '__return_false' );
	}

	/**
	 * Keep hidden comments out of the site-wide comment feed.
	 *
	 * @param string    $where Feed WHERE clause.
	 * @param \WP_Query $query The feed query.
	 * @return string
	 */
	public static function limit_site_feed( $where, $query = null ) {
		global $wpdb;

		if ( ! Scope::any_off() || ( $query instanceof \WP_Query && $query->is_singular() ) ) {
			return $where;
		}
		$kept = Scope::kept_types();
		if ( array() === $kept ) {
			return $where . ' AND 1=0';
		}
		$quoted = array();
		foreach ( $kept as $post_type ) {
			$quoted[] = $wpdb->prepare( '%s', $post_type );
		}
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Each value went through prepare().
		return $where . " AND {$wpdb->posts}.post_type IN ( " . implode( ', ', $quoted ) . ' )';
	}

	/**
	 * Whether the requested comment feed is off. A single-post feed that found no post (with date-based
	 * permalinks, /<slug>/feed/ is read as a page that does not exist) has nothing of its own to keep, so it is
	 * off whenever comments are off for anything; otherwise core would answer it with an empty feed and 200.
	 *
	 * @return bool
	 */
	private static function off_comment_feed(): bool {
		if ( ! is_singular() ) {
			return Scope::none_kept();
		}
		if ( ! get_queried_object() instanceof \WP_Post ) {
			return Scope::any_off();
		}
		return self::viewing_off_post();
	}

	/**
	 * Whether the main query is a single post that has comments off.
	 *
	 * @return bool
	 */
	private static function viewing_off_post(): bool {
		return is_singular() && Scope::is_post_off( (int) get_queried_object_id() );
	}
}
