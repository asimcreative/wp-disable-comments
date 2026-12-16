<?php
/**
 * Comment block rules.
 *
 * @package AsimSaleem\DisableComments
 */

namespace AsimSaleem\DisableComments;

defined( 'ABSPATH' ) || exit;

/**
 * Framework-free rules for the core comment blocks.
 *
 * Blocks are never unregistered: templates and posts that contain them would
 * show "This block is not supported" in the editor. Instead they are hidden
 * from the inserter and print nothing on the front end.
 */
final class BlockRules {

	/**
	 * Blocks tied to the current post's comments.
	 *
	 * @return string[]
	 */
	public static function post_blocks() {
		return array(
			'core/comments',
			'core/post-comments',
			'core/post-comments-form',
			'core/post-comments-count',
			'core/post-comments-link',
		);
	}

	/**
	 * Blocks that list comments from the whole site.
	 *
	 * @return string[]
	 */
	public static function site_blocks() {
		return array( 'core/latest-comments' );
	}

	/**
	 * Whether a block is one of the comment blocks.
	 *
	 * @param mixed $name Block name.
	 * @return bool
	 */
	public static function is_comment_block( $name ) {
		return is_string( $name ) && in_array( $name, array_merge( self::post_blocks(), self::site_blocks() ), true );
	}

	/**
	 * Whether a block's front-end output should be dropped.
	 *
	 * @param string $name          Block name.
	 * @param bool   $everywhere    Comments are disabled everywhere.
	 * @param bool   $post_disabled Comments are disabled for the post being rendered.
	 * @param bool   $hide_existing Existing comments are hidden.
	 * @return bool
	 */
	public static function should_skip_render( $name, $everywhere, $post_disabled, $hide_existing ) {
		if ( ! is_string( $name ) ) {
			return false;
		}
		if ( in_array( $name, self::site_blocks(), true ) ) {
			return $everywhere && $hide_existing;
		}
		if ( ! in_array( $name, self::post_blocks(), true ) ) {
			return false;
		}
		if ( ! $post_disabled ) {
			return false;
		}
		// The form is useless on a closed post; the list only goes when old comments are hidden.
		return 'core/post-comments-form' === $name || $hide_existing;
	}

	/**
	 * Hide comment blocks from the inserter ("register_block_type_args").
	 *
	 * @param array  $args       Block type arguments.
	 * @param string $name       Block name.
	 * @param bool   $everywhere Comments are disabled everywhere.
	 * @return array
	 */
	public static function filter_block_args( $args, $name, $everywhere ) {
		if ( ! $everywhere || ! is_array( $args ) ) {
			return $args;
		}
		if ( ! self::is_comment_block( $name ) ) {
			return $args;
		}
		if ( ! isset( $args['supports'] ) || ! is_array( $args['supports'] ) ) {
			$args['supports'] = array();
		}
		$args['supports']['inserter'] = false;
		return $args;
	}
}
