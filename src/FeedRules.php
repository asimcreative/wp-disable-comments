<?php
/**
 * Comment feed redirect rules.
 *
 * @package AsimSaleem\DisableComments
 */

namespace AsimSaleem\DisableComments;

defined( 'ABSPATH' ) || exit;

/**
 * Framework-free decision for comment feed requests.
 */
final class FeedRules {

	/**
	 * Where a comment feed request should go, or null to serve it.
	 *
	 * A post's comment feed goes to the post itself; the site-wide comments
	 * feed goes to the home page.
	 *
	 * @param bool   $singular      Whether the request is for one post's comment feed.
	 * @param bool   $post_disabled Whether comments are disabled for that post.
	 * @param bool   $site_removed  Whether the site-wide comments feed is removed.
	 * @param string $permalink     Permalink of the post.
	 * @param string $home          Home URL.
	 * @return string|null
	 */
	public static function redirect_target( $singular, $post_disabled, $site_removed, $permalink, $home ) {
		if ( $singular ) {
			if ( ! $post_disabled ) {
				return null;
			}
			return '' !== $permalink ? $permalink : $home;
		}
		return $site_removed ? $home : null;
	}

	/**
	 * SQL condition that keeps comments on disabled post types out of the
	 * site-wide comments feed, with a %s placeholder for every post type.
	 *
	 * @param string   $posts_table Name of the posts table.
	 * @param string[] $disabled    Disabled post types.
	 * @return string Empty when nothing is disabled.
	 */
	public static function exclude_clause( $posts_table, array $disabled ) {
		if ( array() === $disabled ) {
			return '';
		}
		return ' AND ' . $posts_table . '.post_type NOT IN (' . implode( ', ', array_fill( 0, count( $disabled ), '%s' ) ) . ')';
	}
}
