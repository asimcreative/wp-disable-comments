<?php
/**
 * Bulk delete request validation and SQL.
 *
 * @package AsimSaleem\DisableComments
 */

namespace AsimSaleem\DisableComments;

defined( 'ABSPATH' ) || exit;

/**
 * Framework-free part of the bulk delete tool.
 *
 * Validates the form and builds the SQL that the handler passes to
 * $wpdb->prepare(). Comments are deleted in batches of IDs, so the comment
 * cache can be cleaned for exactly the rows that were removed.
 *
 * Only real comments are touched. Plugins keep other records in the comments
 * table too, such as WooCommerce order notes ("order_note"), webhook delivery
 * logs ("webhook_delivery") and Action Scheduler logs ("action_log"). Every
 * query here, including the count shown on the form, is limited to the
 * comment types from comment_types(), so the number shown is the number
 * deleted and those records are never removed.
 */
final class Purge {

	/**
	 * Text the user must type to confirm.
	 */
	const CONFIRMATION = 'DELETE';

	const SCOPE_SPAM       = 'spam';
	const SCOPE_ALL        = 'all';
	const SCOPE_POST_TYPES = 'post_types';

	const BATCH_DEFAULT = 500;
	const BATCH_MAX     = 5000;

	/**
	 * Comment types the tool deletes by default: regular comments (stored as
	 * "comment" or, on older sites, an empty string), pingbacks, trackbacks
	 * and WooCommerce product reviews.
	 */
	const COMMENT_TYPES = array( '', 'comment', 'pingback', 'trackback', 'review' );

	/**
	 * Allowed scopes.
	 *
	 * @return string[]
	 */
	public static function scopes() {
		return array( self::SCOPE_SPAM, self::SCOPE_ALL, self::SCOPE_POST_TYPES );
	}

	/**
	 * Validate a submitted bulk delete form.
	 *
	 * @param mixed    $input     Raw input with "scope", "post_types" and "confirm".
	 * @param string[] $available Post types that may be chosen.
	 * @return array{valid: bool, error: string, scope: string, post_types: string[]}
	 */
	public static function validate( $input, array $available ) {
		$result = array(
			'valid'      => false,
			'error'      => '',
			'scope'      => '',
			'post_types' => array(),
		);

		if ( ! is_array( $input ) ) {
			$result['error'] = 'scope';
			return $result;
		}

		$scope = isset( $input['scope'] ) && is_string( $input['scope'] ) ? $input['scope'] : '';
		if ( ! in_array( $scope, self::scopes(), true ) ) {
			$result['error'] = 'scope';
			return $result;
		}
		$result['scope'] = $scope;

		if ( self::SCOPE_POST_TYPES === $scope ) {
			$types = Settings::sanitize_post_types( isset( $input['post_types'] ) ? $input['post_types'] : array(), $available );
			if ( array() === $types ) {
				$result['error'] = 'post_types';
				return $result;
			}
			$result['post_types'] = $types;
		}

		if ( ! self::is_confirmed( isset( $input['confirm'] ) ? $input['confirm'] : '' ) ) {
			$result['error'] = 'confirmation';
			return $result;
		}

		$result['valid'] = true;
		return $result;
	}

	/**
	 * Whether the typed confirmation matches. Surrounding spaces are ignored,
	 * case is not, so the word has to be typed on purpose.
	 *
	 * @param mixed $typed Typed text.
	 * @return bool
	 */
	public static function is_confirmed( $typed ) {
		return is_string( $typed ) && self::CONFIRMATION === trim( $typed );
	}

	/**
	 * Clamp a batch size.
	 *
	 * @param mixed $size Requested size.
	 * @return int
	 */
	public static function batch_size( $size ) {
		$size = is_numeric( $size ) ? (int) $size : self::BATCH_DEFAULT;
		return max( 1, min( self::BATCH_MAX, $size ) );
	}

	/**
	 * Clean a list of comment types. comment_type is a VARCHAR(20) column, so
	 * anything longer or with other characters is dropped. The empty string
	 * is kept: older comments are stored with an empty type.
	 *
	 * @param mixed $types Raw list, for example from the wpdc_purge_comment_types filter.
	 * @return string[] Unique types; the defaults when nothing valid is left.
	 */
	public static function comment_types( $types = null ) {
		if ( ! is_array( $types ) ) {
			return self::COMMENT_TYPES;
		}
		$clean = array();
		foreach ( $types as $type ) {
			if ( is_string( $type ) && preg_match( '/^[A-Za-z0-9_-]{0,20}$/', $type ) ) {
				$clean[ $type ] = $type;
			}
		}
		return array() === $clean ? self::COMMENT_TYPES : array_values( $clean );
	}

	/**
	 * Query for the next batch of comment IDs and their post IDs.
	 *
	 * @param string        $comments      Comments table.
	 * @param string        $posts         Posts table.
	 * @param string        $scope         Scope.
	 * @param string[]      $post_types    Post types for the "post_types" scope.
	 * @param int           $batch         Batch size.
	 * @param string[]|null $comment_types Comment types to delete; null for the defaults.
	 * @return array{0: string, 1: array} SQL with placeholders and its arguments.
	 * @throws \InvalidArgumentException For an unknown scope, a missing post type or a bad table name.
	 */
	public static function select_batch( $comments, $posts, $scope, array $post_types, $batch, $comment_types = null ) {
		list( $from, $where, $args ) = self::scope_sql( $comments, $posts, $scope, $post_types, $comment_types );
		$args[]                      = self::batch_size( $batch );

		return array(
			"SELECT c.comment_ID, c.comment_post_ID FROM {$from} WHERE {$where} ORDER BY c.comment_ID LIMIT %d",
			$args,
		);
	}

	/**
	 * Query that counts what select_batch() would delete for the same scope,
	 * so the number shown on the form matches the rows removed.
	 *
	 * @param string        $comments      Comments table.
	 * @param string        $posts         Posts table.
	 * @param string        $scope         Scope.
	 * @param string[]      $post_types    Post types for the "post_types" scope.
	 * @param string[]|null $comment_types Comment types to delete; null for the defaults.
	 * @return array{0: string, 1: array} SQL with placeholders and its arguments.
	 * @throws \InvalidArgumentException For an unknown scope, a missing post type or a bad table name.
	 */
	public static function count_query( $comments, $posts, $scope, array $post_types, $comment_types = null ) {
		list( $from, $where, $args ) = self::scope_sql( $comments, $posts, $scope, $post_types, $comment_types );

		return array( "SELECT COUNT(*) FROM {$from} WHERE {$where}", $args );
	}

	/**
	 * FROM and WHERE parts shared by select_batch() and count_query().
	 *
	 * @param string        $comments      Comments table.
	 * @param string        $posts         Posts table.
	 * @param string        $scope         Scope.
	 * @param string[]      $post_types    Post types for the "post_types" scope.
	 * @param string[]|null $comment_types Comment types to delete; null for the defaults.
	 * @return array{0: string, 1: string, 2: array} FROM, WHERE and the WHERE arguments.
	 * @throws \InvalidArgumentException For an unknown scope, a missing post type or a bad table name.
	 */
	private static function scope_sql( $comments, $posts, $scope, array $post_types, $comment_types ) {
		$comments = self::table( $comments );
		$posts    = self::table( $posts );
		$types    = self::comment_types( $comment_types );
		$by_type  = 'c.comment_type IN (' . self::placeholders( count( $types ), '%s' ) . ')';

		switch ( $scope ) {
			case self::SCOPE_SPAM:
				return array(
					"`{$comments}` c",
					"c.comment_approved = %s AND {$by_type}",
					array_merge( array( 'spam' ), $types ),
				);

			case self::SCOPE_ALL:
				return array( "`{$comments}` c", $by_type, $types );

			case self::SCOPE_POST_TYPES:
				if ( array() === $post_types ) {
					throw new \InvalidArgumentException( 'At least one post type is required.' );
				}
				return array(
					"`{$comments}` c INNER JOIN `{$posts}` p ON p.ID = c.comment_post_ID",
					'p.post_type IN (' . self::placeholders( count( $post_types ), '%s' ) . ") AND {$by_type}",
					array_merge( array_values( $post_types ), $types ),
				);
		}

		throw new \InvalidArgumentException( 'Unknown scope.' );
	}

	/**
	 * Statements that delete a batch: meta first, then the comments, and
	 * replies to deleted comments move up to the top level.
	 *
	 * @param string $comments    Comments table.
	 * @param string $commentmeta Comment meta table.
	 * @param int[]  $ids         Comment IDs.
	 * @return array<int, array{0: string, 1: array}>
	 */
	public static function delete_batch( $comments, $commentmeta, array $ids ) {
		$comments    = self::table( $comments );
		$commentmeta = self::table( $commentmeta );
		$ids         = self::ids( $ids );
		if ( array() === $ids ) {
			return array();
		}
		$in = self::placeholders( count( $ids ), '%d' );

		return array(
			array( "DELETE FROM `{$commentmeta}` WHERE comment_id IN ({$in})", $ids ),
			array( "DELETE FROM `{$comments}` WHERE comment_ID IN ({$in})", $ids ),
			array( "UPDATE `{$comments}` SET comment_parent = 0 WHERE comment_parent IN ({$in})", $ids ),
		);
	}

	/**
	 * Statement that recounts stored comment counts after a purge, or null
	 * when counts do not change (spam is never counted).
	 *
	 * Counts are recounted from the approved rows that are left, the way
	 * wp_update_comment_count_now() counts them, instead of being set to 0:
	 * records the tool keeps, such as order notes, still count.
	 *
	 * @param string   $posts      Posts table.
	 * @param string   $scope      Scope.
	 * @param string[] $post_types Post types for the "post_types" scope.
	 * @param string   $comments   Comments table.
	 * @return array{0: string, 1: array}|null
	 */
	public static function recount( $posts, $scope, array $post_types, $comments ) {
		$posts    = self::table( $posts );
		$comments = self::table( $comments );
		$count    = "SELECT COUNT(*) FROM `{$comments}` WHERE `{$comments}`.comment_post_ID = `{$posts}`.ID AND `{$comments}`.comment_approved = %s";

		if ( self::SCOPE_ALL === $scope ) {
			return array( "UPDATE `{$posts}` SET comment_count = ({$count}) WHERE comment_count <> %d", array( '1', 0 ) );
		}
		if ( self::SCOPE_POST_TYPES === $scope && array() !== $post_types ) {
			return array(
				"UPDATE `{$posts}` SET comment_count = ({$count}) WHERE post_type IN (" . self::placeholders( count( $post_types ), '%s' ) . ')',
				array_merge( array( '1' ), array_values( $post_types ) ),
			);
		}
		return null;
	}

	/**
	 * Comma separated placeholders.
	 *
	 * @param int    $count       How many.
	 * @param string $placeholder "%s" or "%d".
	 * @return string
	 */
	public static function placeholders( $count, $placeholder ) {
		return implode( ', ', array_fill( 0, max( 1, (int) $count ), $placeholder ) );
	}

	/**
	 * Positive integer IDs, deduplicated.
	 *
	 * @param array $ids Raw IDs.
	 * @return int[]
	 */
	public static function ids( array $ids ) {
		$clean = array();
		foreach ( $ids as $id ) {
			$id = (int) $id;
			if ( $id > 0 ) {
				$clean[ $id ] = $id;
			}
		}
		return array_values( $clean );
	}

	/**
	 * Table names come from $wpdb, but they are interpolated into SQL, so only
	 * plain identifiers are accepted.
	 *
	 * @param mixed $name Table name.
	 * @return string
	 * @throws \InvalidArgumentException For anything but letters, digits and underscores.
	 */
	private static function table( $name ) {
		if ( ! is_string( $name ) || ! preg_match( '/^[A-Za-z0-9_]{1,64}$/', $name ) ) {
			throw new \InvalidArgumentException( 'Invalid table name.' );
		}
		return $name;
	}
}
