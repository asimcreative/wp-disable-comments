<?php
/**
 * Runs the bulk delete SQL against a real (SQLite) database.
 *
 * @package AsimSaleem\DisableComments
 */

namespace AsimSaleem\DisableComments\Tests\Unit;

use AsimSaleem\DisableComments\Purge;
use PHPUnit\Framework\TestCase;

/**
 * The same loop PurgeRunner runs, with $wpdb->prepare() placeholders mapped
 * to PDO ones, so the rows that are counted and deleted can be checked.
 */
final class PurgeDatabaseTest extends TestCase {

	/**
	 * Database.
	 *
	 * @var \PDO
	 */
	private $db;

	protected function setUp(): void {
		if ( ! extension_loaded( 'pdo_sqlite' ) ) {
			$this->markTestSkipped( 'pdo_sqlite is not available.' );
		}

		$this->db = new \PDO( 'sqlite::memory:' );
		$this->db->setAttribute( \PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION );
		$this->db->exec( 'CREATE TABLE wp_posts (ID INTEGER PRIMARY KEY, post_type TEXT, comment_count INTEGER DEFAULT 0)' );
		$this->db->exec( 'CREATE TABLE wp_comments (comment_ID INTEGER PRIMARY KEY, comment_post_ID INTEGER, comment_approved TEXT, comment_type TEXT, comment_parent INTEGER DEFAULT 0)' );
		$this->db->exec( 'CREATE TABLE wp_commentmeta (meta_id INTEGER PRIMARY KEY, comment_id INTEGER, meta_key TEXT)' );

		// 1 = post, 2 = product, 3 = shop_order, 4 = scheduled-action.
		$this->db->exec( "INSERT INTO wp_posts (ID, post_type, comment_count) VALUES (1, 'post', 3), (2, 'product', 1), (3, 'shop_order', 2), (4, 'scheduled-action', 1)" );

		$rows = array(
			array( 1, '1', 'comment' ),
			array( 1, '1', '' ),
			array( 1, '1', 'pingback' ),
			array( 1, 'spam', 'comment' ),
			array( 1, 'trash', 'trackback' ),
			array( 2, '1', 'review' ),
			array( 2, 'spam', 'review' ),
			array( 3, '1', 'order_note' ),
			array( 3, '1', 'order_note' ),
			array( 3, 'spam', 'order_note' ),
			array( 3, '1', 'webhook_delivery' ),
			array( 4, '1', 'action_log' ),
		);
		$insert = $this->db->prepare( 'INSERT INTO wp_comments (comment_post_ID, comment_approved, comment_type) VALUES (?, ?, ?)' );
		foreach ( $rows as $row ) {
			$insert->execute( $row );
		}
		$this->db->exec( 'INSERT INTO wp_commentmeta (comment_id, meta_key) SELECT comment_ID, comment_type FROM wp_comments' );
	}

	public function test_all_keeps_order_notes_and_other_records() {
		$shown   = $this->shown( 'all' );
		$deleted = $this->purge( 'all' );

		$this->assertSame( 7, $shown );
		$this->assertSame( $shown, $deleted );
		$this->assertSame(
			array( 'action_log', 'order_note', 'order_note', 'order_note', 'webhook_delivery' ),
			$this->column( 'SELECT comment_type FROM wp_comments ORDER BY comment_type' )
		);
		$this->assertSame(
			array( 'action_log', 'order_note', 'order_note', 'order_note', 'webhook_delivery' ),
			$this->column( 'SELECT meta_key FROM wp_commentmeta ORDER BY meta_key' )
		);
	}

	public function test_all_recounts_instead_of_zeroing() {
		$this->purge( 'all' );

		$this->assertSame(
			array( '0', '0', '3', '1' ),
			$this->column( 'SELECT comment_count FROM wp_posts ORDER BY ID' )
		);
	}

	public function test_spam_count_matches_rows_deleted() {
		$shown   = $this->shown( 'spam' );
		$deleted = $this->purge( 'spam' );

		$this->assertSame( 2, $shown );
		$this->assertSame( $shown, $deleted );
		$this->assertSame( 1, (int) $this->db->query( "SELECT COUNT(*) FROM wp_comments WHERE comment_approved = 'spam'" )->fetchColumn() );
	}

	public function test_post_types_scope_keeps_other_records_on_those_posts() {
		$shown   = $this->shown( 'post_types', array( 'shop_order', 'product' ) );
		$deleted = $this->purge( 'post_types', array( 'shop_order', 'product' ) );

		$this->assertSame( 2, $shown );
		$this->assertSame( $shown, $deleted );
		$this->assertSame( 4, (int) $this->db->query( 'SELECT COUNT(*) FROM wp_comments WHERE comment_post_ID = 3' )->fetchColumn() );
	}

	public function test_filtered_types_widen_the_scope_for_count_and_delete_alike() {
		$types   = array_merge( Purge::COMMENT_TYPES, array( 'webhook_delivery' ) );
		$shown   = $this->shown( 'all', array(), $types );
		$deleted = $this->purge( 'all', array(), $types );

		$this->assertSame( 8, $shown );
		$this->assertSame( $shown, $deleted );
	}

	/**
	 * Number the form shows.
	 *
	 * @param string        $scope      Scope.
	 * @param string[]      $post_types Post types.
	 * @param string[]|null $types      Comment types.
	 * @return int
	 */
	private function shown( $scope, array $post_types = array(), $types = null ) {
		list( $sql, $args ) = Purge::count_query( 'wp_comments', 'wp_posts', $scope, $post_types, $types );
		return (int) $this->run_sql( $sql, $args )->fetchColumn();
	}

	/**
	 * Same loop as PurgeRunner::run().
	 *
	 * @param string        $scope      Scope.
	 * @param string[]      $post_types Post types.
	 * @param string[]|null $types      Comment types.
	 * @return int Rows deleted.
	 */
	private function purge( $scope, array $post_types = array(), $types = null ) {
		$deleted = 0;
		for ( $i = 0; $i < 100; $i++ ) {
			list( $sql, $args ) = Purge::select_batch( 'wp_comments', 'wp_posts', $scope, $post_types, 2, $types );
			$ids                = $this->run_sql( $sql, $args )->fetchAll( \PDO::FETCH_COLUMN, 0 );
			if ( array() === $ids ) {
				break;
			}
			foreach ( Purge::delete_batch( 'wp_comments', 'wp_commentmeta', $ids ) as $statement ) {
				$this->run_sql( $statement[0], $statement[1] );
			}
			$deleted += count( $ids );
		}

		$recount = Purge::recount( 'wp_posts', $scope, $post_types, 'wp_comments' );
		if ( null !== $recount ) {
			$this->run_sql( $recount[0], $recount[1] );
		}
		return $deleted;
	}

	/**
	 * Run SQL written for $wpdb->prepare().
	 *
	 * @param string $sql  SQL with %s and %d placeholders.
	 * @param array  $args Arguments.
	 * @return \PDOStatement
	 */
	private function run_sql( $sql, array $args ) {
		$this->assertSame( substr_count( $sql, '%' ), count( $args ), $sql );
		$statement = $this->db->prepare( str_replace( array( '%s', '%d' ), '?', $sql ) );
		foreach ( array_values( $args ) as $i => $arg ) {
			$statement->bindValue( $i + 1, $arg, is_int( $arg ) ? \PDO::PARAM_INT : \PDO::PARAM_STR );
		}
		$statement->execute();
		return $statement;
	}

	/**
	 * First column of a query as strings.
	 *
	 * @param string $sql SQL.
	 * @return string[]
	 */
	private function column( $sql ) {
		return array_map( 'strval', $this->db->query( $sql )->fetchAll( \PDO::FETCH_COLUMN, 0 ) );
	}
}
