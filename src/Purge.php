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
	 * Query for the next batch of comment IDs and their post IDs.
	 *
	 * @param string   $comments   Comments table.
	 * @param string   $posts      Posts table.
	 * @param string   $scope      Scope.
	 * @param string[] $post_types Post types for the "post_types" scope.
	 * @param int      $batch      Batch size.
	 * @return array{0: string, 1: array} SQL with placeholders and its arguments.
	 * @throws \InvalidArgumentException For an unknown scope, a missing post type or a bad table name.
	 */
	public static function select_batch( $comments, $posts, $scope, array $post_types, $batch ) {
		$comments = self::table( $comments );
		$posts    = self::table( $posts );
		$batch    = self::batch_size( $batch );

		switch ( $scope ) {
			case self::SCOPE_SPAM:
				return array(
					"SELECT comment_ID, comment_post_ID FROM `{$comments}` WHERE comment_approved = %s ORDER BY comment_ID LIMIT %d",
					array( 'spam', $batch ),
				);

			case self::SCOPE_ALL:
				return array(
					"SELECT comment_ID, comment_post_ID FROM `{$comments}` ORDER BY comment_ID LIMIT %d",
					array( $batch ),
				);

			case self::SCOPE_POST_TYPES:
				if ( array() === $post_types ) {
					throw new \InvalidArgumentException( 'At least one post type is required.' );
				}
				return array(
					"SELECT c.comment_ID, c.comment_post_ID FROM `{$comments}` c INNER JOIN `{$posts}` p ON p.ID = c.comment_post_ID WHERE p.post_type IN (" . self::placeholders( count( $post_types ), '%s' ) . ') ORDER BY c.comment_ID LIMIT %d',
					array_merge( array_values( $post_types ), array( $batch ) ),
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
	 * Statement that resets stored comment counts after a purge, or null when
	 * counts do not change (spam is never counted).
	 *
	 * @param string   $posts      Posts table.
	 * @param string   $scope      Scope.
	 * @param string[] $post_types Post types for the "post_types" scope.
	 * @return array{0: string, 1: array}|null
	 */
	public static function recount( $posts, $scope, array $post_types ) {
		$posts = self::table( $posts );

		if ( self::SCOPE_ALL === $scope ) {
			return array( "UPDATE `{$posts}` SET comment_count = 0 WHERE comment_count <> %d", array( 0 ) );
		}
		if ( self::SCOPE_POST_TYPES === $scope && array() !== $post_types ) {
			return array(
				"UPDATE `{$posts}` SET comment_count = 0 WHERE post_type IN (" . self::placeholders( count( $post_types ), '%s' ) . ')',
				array_values( $post_types ),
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
