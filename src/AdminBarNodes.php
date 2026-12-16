<?php
/**
 * Admin bar node selection.
 *
 * @package AsimSaleem\DisableComments
 */

namespace AsimSaleem\DisableComments;

defined( 'ABSPATH' ) || exit;

/**
 * Framework-free choice of the comment nodes to drop from the admin bar.
 */
final class AdminBarNodes {

	/**
	 * Comment nodes to remove.
	 *
	 * "comments" is the speech bubble with the pending count. On multisite,
	 * "My Sites" has a "Manage Comments" item per site, with the ID
	 * "blog-{id}-c". Those are removed for the current site, or for every site
	 * when the network admin forces comments off everywhere.
	 *
	 * @param string[] $node_ids     IDs of the nodes currently in the bar.
	 * @param int      $current_blog Current site ID.
	 * @param bool     $all_sites    Remove the item for every site.
	 * @return string[]
	 */
	public static function to_remove( array $node_ids, $current_blog, $all_sites ) {
		$remove = array();
		foreach ( $node_ids as $id ) {
			if ( ! is_string( $id ) ) {
				continue;
			}
			if ( 'comments' === $id ) {
				$remove[] = $id;
				continue;
			}
			if ( preg_match( '/^blog-(\d+)-c$/', $id, $match ) && ( $all_sites || (int) $match[1] === (int) $current_blog ) ) {
				$remove[] = $id;
			}
		}
		return $remove;
	}
}
