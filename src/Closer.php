<?php
/**
 * Closes comments and pingbacks at read time and hides stored comments (SPEC §7 F2, F3, §9).
 *
 * @package Performant\DisableComments
 */

namespace Performant\DisableComments;

/**
 * Read-time filters only: nothing is written, so deactivating loses nothing (SPEC §6.3, §6.8).
 */
final class Closer {

	/**
	 * Core blocks that render comments UI.
	 */
	private const BLOCKS = array(
		'core/comments',
		'core/post-comments-form',
		'core/comments-title',
		'core/comment-template',
		'core/comments-pagination',
		'core/post-comments-count',
		'core/post-comments-link',
		'core/post-comments',
	);

	/**
	 * Add the filters.
	 */
	public static function register(): void {
		add_filter( 'comments_open', array( self::class, 'close' ), 20, 2 );
		add_filter( 'pings_open', array( self::class, 'close' ), 20, 2 );
		add_filter( 'comments_array', array( self::class, 'hide_comments' ), 20, 2 );
		add_filter( 'get_comments_number', array( self::class, 'zero_count' ), 20, 2 );
		add_filter( 'comments_template', array( self::class, 'empty_template' ), 20 );
		add_filter( 'pre_render_block', array( self::class, 'skip_block' ), 20, 3 );
	}

	/**
	 * Remove the filters.
	 */
	public static function unregister(): void {
		remove_filter( 'comments_open', array( self::class, 'close' ), 20 );
		remove_filter( 'pings_open', array( self::class, 'close' ), 20 );
		remove_filter( 'comments_array', array( self::class, 'hide_comments' ), 20 );
		remove_filter( 'get_comments_number', array( self::class, 'zero_count' ), 20 );
		remove_filter( 'comments_template', array( self::class, 'empty_template' ), 20 );
		remove_filter( 'pre_render_block', array( self::class, 'skip_block' ), 20 );
	}

	/**
	 * Closed for an off post.
	 *
	 * @param bool         $open    Whether open.
	 * @param int|\WP_Post $post_id Post ID.
	 * @return bool
	 */
	public static function close( $open, $post_id = 0 ) {
		return self::off( $post_id ) ? false : $open;
	}

	/**
	 * No comments for an off post.
	 *
	 * @param array<mixed> $comments Comments.
	 * @param int|\WP_Post $post_id  Post ID.
	 * @return array<mixed>
	 */
	public static function hide_comments( $comments, $post_id = 0 ) {
		return self::off( $post_id ) ? array() : $comments;
	}

	/**
	 * Zero for an off post.
	 *
	 * @param int|string   $count   Count.
	 * @param int|\WP_Post $post_id Post ID.
	 * @return int|string
	 */
	public static function zero_count( $count, $post_id = 0 ) {
		return self::off( $post_id ) ? 0 : $count;
	}

	/**
	 * The empty template for an off post, or the theme's own when PERFDC_KEEP_COMMENTS_TEMPLATE is true (F12).
	 * Comments stay hidden and closed either way: the other filters still apply.
	 *
	 * @param string $template Theme template path.
	 * @return string
	 */
	public static function empty_template( $template ) {
		if ( ! self::off( 0 ) || Constants::keep_comments_template() ) {
			return $template;
		}
		return PERFDC_DIR . '/templates/no-comments.php';
	}

	/**
	 * Render nothing for a comments block on an off post.
	 *
	 * @param string|null         $pre          Pre-rendered content.
	 * @param array<string,mixed> $parsed_block Parsed block.
	 * @param \WP_Block|null      $parent_block Parent block.
	 * @return string|null
	 */
	public static function skip_block( $pre, $parsed_block, $parent_block = null ) {
		$name = $parsed_block['blockName'] ?? '';
		if ( ! in_array( $name, self::BLOCKS, true ) ) {
			return $pre;
		}
		$post_id = 0;
		if ( is_object( $parent_block ) && isset( $parent_block->context['postId'] ) ) {
			$post_id = (int) $parent_block->context['postId'];
		}
		return self::off( $post_id ) ? '' : $pre;
	}

	/**
	 * Whether the post (or the current post when empty) has comments off.
	 *
	 * @param int|\WP_Post $post Post.
	 * @return bool
	 */
	private static function off( $post ): bool {
		if ( empty( $post ) ) {
			$post = get_the_ID();
		}
		return $post ? Scope::is_post_off( $post ) : false;
	}
}
