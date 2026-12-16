<?php
/**
 * Runs a bulk delete against the database.
 *
 * @package AsimSaleem\DisableComments
 */

namespace AsimSaleem\DisableComments;

defined( 'ABSPATH' ) || exit;

/**
 * Deletes comments in batches with the SQL built by Purge.
 *
 * Direct queries are used on purpose: wp_delete_comment() runs several
 * queries and hooks per comment, which times out on sites with hundreds of
 * thousands of spam comments. Caches are cleaned for every deleted comment
 * and every affected post.
 */
final class PurgeRunner {

	/**
	 * Upper bound on batches, as a guard against a loop that never ends.
	 */
	const MAX_BATCHES = 10000;

	/**
	 * Comment types the tool may delete, after the wpdc_purge_comment_types filter.
	 *
	 * @return string[]
	 */
	public static function comment_types() {
		/**
		 * Filter which comment types the bulk delete tool counts and deletes.
		 *
		 * Records that are not comments, such as WooCommerce order notes,
		 * are left out by default. Add a type here only if it really is a
		 * comment.
		 *
		 * @param string[] $types Comment types. Default: "", "comment", "pingback", "trackback", "review".
		 */
		return Purge::comment_types( apply_filters( 'wpdc_purge_comment_types', Purge::COMMENT_TYPES ) );
	}

	/**
	 * How many comments run() would delete for a scope.
	 *
	 * @param string   $scope      One of the Purge::SCOPE_* constants.
	 * @param string[] $post_types Post types for the "post_types" scope.
	 * @return int
	 */
	public static function count( $scope, array $post_types = array() ) {
		global $wpdb;

		list( $sql, $args ) = Purge::count_query( $wpdb->comments, $wpdb->posts, $scope, $post_types, self::comment_types() );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- SQL with placeholders from Purge, table names validated there; the count must be current.
		return (int) $wpdb->get_var( $wpdb->prepare( $sql, $args ) );
	}

	/**
	 * Delete comments.
	 *
	 * @param string   $scope      One of the Purge::SCOPE_* constants.
	 * @param string[] $post_types Post types for the "post_types" scope.
	 * @return int Number of deleted comments.
	 */
	public static function run( $scope, array $post_types = array() ) {
		global $wpdb;

		/**
		 * Filter how many comments are deleted per query.
		 *
		 * @param int $size Batch size, 1 to 5000.
		 */
		$batch    = Purge::batch_size( apply_filters( 'wpdc_purge_batch_size', Purge::BATCH_DEFAULT ) );
		$types    = self::comment_types();
		$deleted  = 0;
		$post_ids = array();

		for ( $i = 0; $i < self::MAX_BATCHES; $i++ ) {
			list( $sql, $args ) = Purge::select_batch( $wpdb->comments, $wpdb->posts, $scope, $post_types, $batch, $types );

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- SQL with placeholders from Purge, table names validated there.
			$rows = $wpdb->get_results( $wpdb->prepare( $sql, $args ), ARRAY_A );
			if ( empty( $rows ) ) {
				break;
			}

			$ids = array();
			foreach ( $rows as $row ) {
				$ids[]                                     = (int) $row['comment_ID'];
				$post_ids[ (int) $row['comment_post_ID'] ] = true;
			}

			$ok = true;
			foreach ( Purge::delete_batch( $wpdb->comments, $wpdb->commentmeta, $ids ) as $statement ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- See above; caches are cleaned below.
				if ( false === $wpdb->query( $wpdb->prepare( $statement[0], $statement[1] ) ) ) {
					$ok = false;
					break;
				}
			}

			clean_comment_cache( $ids );
			if ( ! $ok ) {
				break;
			}
			$deleted += count( $ids );
		}

		$recount = Purge::recount( $wpdb->posts, $scope, $post_types, $wpdb->comments );
		if ( null !== $recount ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- See above.
			$wpdb->query( $wpdb->prepare( $recount[0], $recount[1] ) );
		}

		foreach ( array_keys( $post_ids ) as $post_id ) {
			if ( $post_id > 0 ) {
				clean_post_cache( $post_id );
			}
		}
		wp_cache_set_comments_last_changed();

		/**
		 * Fires after a bulk delete.
		 *
		 * @param int      $deleted    Number of deleted comments.
		 * @param string   $scope      "spam", "all" or "post_types".
		 * @param string[] $post_types Post types for the "post_types" scope.
		 */
		do_action( 'wpdc_comments_purged', $deleted, $scope, $post_types );

		return $deleted;
	}
}
