<?php
/**
 * Front-end scripts and widgets for comments (SPEC §7 F5, F2, §9).
 *
 * @package Performant\DisableComments
 */

namespace Performant\DisableComments;

/**
 * Drops the comment-reply script where comments are off, and the Recent Comments widget and Latest Comments
 * block when no type keeps comments. Otherwise their lists show only comments of kept types. Runtime only.
 */
final class Assets {

	/**
	 * Add the hooks.
	 */
	public static function register(): void {
		add_action( 'wp_enqueue_scripts', array( self::class, 'dequeue_reply_script' ), PHP_INT_MAX );
		add_action( 'widgets_init', array( self::class, 'unregister_widget' ), 99 );
		add_filter( 'pre_render_block', array( self::class, 'skip_latest_comments' ), 10, 2 );
		add_filter( 'widget_comments_args', array( self::class, 'limit_widget_args' ) );
	}

	/**
	 * Remove the hooks.
	 */
	public static function unregister(): void {
		remove_action( 'wp_enqueue_scripts', array( self::class, 'dequeue_reply_script' ), PHP_INT_MAX );
		remove_action( 'widgets_init', array( self::class, 'unregister_widget' ), 99 );
		remove_filter( 'pre_render_block', array( self::class, 'skip_latest_comments' ), 10 );
		remove_filter( 'widget_comments_args', array( self::class, 'limit_widget_args' ) );
	}

	/**
	 * Dequeue comment-reply when no type keeps comments, or the viewed post is off.
	 */
	public static function dequeue_reply_script(): void {
		if ( Scope::none_kept() || ( is_singular() && Scope::is_post_off( (int) get_queried_object_id() ) ) ) {
			wp_dequeue_script( 'comment-reply' );
		}
	}

	/**
	 * Unregister the Recent Comments widget when no type keeps comments.
	 */
	public static function unregister_widget(): void {
		if ( Scope::none_kept() ) {
			unregister_widget( 'WP_Widget_Recent_Comments' );
		}
	}

	/**
	 * Render the Latest Comments block as nothing when no type keeps comments.
	 *
	 * @param string|null         $pre_render Short-circuit value.
	 * @param array<string,mixed> $block      Parsed block.
	 * @return string|null
	 */
	public static function skip_latest_comments( $pre_render, $block ) {
		if ( 'core/latest-comments' === ( $block['blockName'] ?? '' ) && Scope::none_kept() ) {
			return '';
		}
		return $pre_render;
	}

	/**
	 * Limit the widget's and block's comment query to the kept types.
	 *
	 * @param array<string,mixed> $args get_comments() arguments.
	 * @return array<string,mixed>
	 */
	public static function limit_widget_args( $args ) {
		if ( Scope::any_off() ) {
			$args['post_type'] = Scope::kept_types();
		}
		return $args;
	}
}
