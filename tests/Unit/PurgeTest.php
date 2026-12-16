<?php
/**
 * Bulk delete tests.
 *
 * @package AsimSaleem\DisableComments
 */

namespace AsimSaleem\DisableComments\Tests\Unit;

use AsimSaleem\DisableComments\Purge;
use PHPUnit\Framework\TestCase;

final class PurgeTest extends TestCase {

	const TYPES = array( 'post', 'page', 'product' );

	public function test_spam_with_confirmation_is_valid() {
		$result = Purge::validate(
			array(
				'scope'   => 'spam',
				'confirm' => 'DELETE',
			),
			self::TYPES
		);

		$this->assertTrue( $result['valid'] );
		$this->assertSame( '', $result['error'] );
		$this->assertSame( 'spam', $result['scope'] );
		$this->assertSame( array(), $result['post_types'] );
	}

	public function test_confirmation_is_required_and_case_sensitive() {
		foreach ( array( '', 'delete', 'Delete', 'DELETE ALL', null, array( 'DELETE' ) ) as $typed ) {
			$result = Purge::validate(
				array(
					'scope'   => 'all',
					'confirm' => $typed,
				),
				self::TYPES
			);
			$this->assertFalse( $result['valid'] );
			$this->assertSame( 'confirmation', $result['error'] );
		}
	}

	public function test_confirmation_ignores_surrounding_spaces() {
		$this->assertTrue( Purge::is_confirmed( "  DELETE\n" ) );
		$this->assertFalse( Purge::is_confirmed( 'DEL ETE' ) );
	}

	public function test_unknown_scope_is_rejected() {
		$this->assertSame( 'scope', Purge::validate( array( 'scope' => 'trash', 'confirm' => 'DELETE' ), self::TYPES )['error'] );
		$this->assertSame( 'scope', Purge::validate( 'spam', self::TYPES )['error'] );
		$this->assertSame( 'scope', Purge::validate( array(), self::TYPES )['error'] );
	}

	public function test_post_types_scope_needs_known_types() {
		$result = Purge::validate(
			array(
				'scope'      => 'post_types',
				'post_types' => array( 'ghost' ),
				'confirm'    => 'DELETE',
			),
			self::TYPES
		);
		$this->assertSame( 'post_types', $result['error'] );

		$result = Purge::validate(
			array(
				'scope'      => 'post_types',
				'post_types' => array( 'page', 'ghost', 'product' ),
				'confirm'    => 'DELETE',
			),
			self::TYPES
		);
		$this->assertTrue( $result['valid'] );
		$this->assertSame( array( 'page', 'product' ), $result['post_types'] );
	}

	public function test_post_types_are_ignored_for_other_scopes() {
		$result = Purge::validate(
			array(
				'scope'      => 'all',
				'post_types' => array( 'page' ),
				'confirm'    => 'DELETE',
			),
			self::TYPES
		);
		$this->assertSame( array(), $result['post_types'] );
	}

	public function test_batch_size_is_clamped() {
		$this->assertSame( Purge::BATCH_DEFAULT, Purge::batch_size( null ) );
		$this->assertSame( 1, Purge::batch_size( -10 ) );
		$this->assertSame( Purge::BATCH_MAX, Purge::batch_size( '999999' ) );
		$this->assertSame( 250, Purge::batch_size( '250' ) );
	}

	public function test_select_spam_batch() {
		list( $sql, $args ) = Purge::select_batch( 'wp_comments', 'wp_posts', 'spam', array(), 100 );

		$this->assertSame( 'SELECT c.comment_ID, c.comment_post_ID FROM `wp_comments` c WHERE c.comment_approved = %s AND c.comment_type IN (%s, %s, %s, %s, %s) ORDER BY c.comment_ID LIMIT %d', $sql );
		$this->assertSame( array( 'spam', '', 'comment', 'pingback', 'trackback', 'review', 100 ), $args );
	}

	public function test_select_all_batch() {
		list( $sql, $args ) = Purge::select_batch( 'wp_2_comments', 'wp_2_posts', 'all', array( 'page' ), 0 );

		$this->assertSame( 'SELECT c.comment_ID, c.comment_post_ID FROM `wp_2_comments` c WHERE c.comment_type IN (%s, %s, %s, %s, %s) ORDER BY c.comment_ID LIMIT %d', $sql );
		$this->assertSame( array( '', 'comment', 'pingback', 'trackback', 'review', 1 ), $args );
		$this->assertNotContains( 'order_note', $args );
	}

	public function test_select_post_types_batch_joins_posts() {
		list( $sql, $args ) = Purge::select_batch( 'wp_comments', 'wp_posts', 'post_types', array( 'page', 'product' ), 500 );

		$this->assertSame(
			'SELECT c.comment_ID, c.comment_post_ID FROM `wp_comments` c INNER JOIN `wp_posts` p ON p.ID = c.comment_post_ID WHERE p.post_type IN (%s, %s) AND c.comment_type IN (%s, %s, %s, %s, %s) ORDER BY c.comment_ID LIMIT %d',
			$sql
		);
		$this->assertSame( array( 'page', 'product', '', 'comment', 'pingback', 'trackback', 'review', 500 ), $args );
		$this->assertSame( substr_count( $sql, '%' ), count( $args ) );
	}

	public function test_select_rejects_bad_input() {
		$this->expectException( \InvalidArgumentException::class );
		Purge::select_batch( 'wp_comments', 'wp_posts', 'post_types', array(), 10 );
	}

	public function test_select_rejects_unknown_scope() {
		$this->expectException( \InvalidArgumentException::class );
		Purge::select_batch( 'wp_comments', 'wp_posts', 'everything', array(), 10 );
	}

	public function test_table_names_are_validated() {
		$this->expectException( \InvalidArgumentException::class );
		Purge::select_batch( 'wp_comments`; DROP TABLE wp_users; --', 'wp_posts', 'all', array(), 10 );
	}

	public function test_delete_batch_statements() {
		$statements = Purge::delete_batch( 'wp_comments', 'wp_commentmeta', array( 3, '7', 3, 0, -2 ) );

		$this->assertCount( 3, $statements );
		$this->assertSame( array( 'DELETE FROM `wp_commentmeta` WHERE comment_id IN (%d, %d)', array( 3, 7 ) ), $statements[0] );
		$this->assertSame( array( 'DELETE FROM `wp_comments` WHERE comment_ID IN (%d, %d)', array( 3, 7 ) ), $statements[1] );
		$this->assertSame( array( 'UPDATE `wp_comments` SET comment_parent = 0 WHERE comment_parent IN (%d, %d)', array( 3, 7 ) ), $statements[2] );
	}

	public function test_delete_batch_with_no_ids_does_nothing() {
		$this->assertSame( array(), Purge::delete_batch( 'wp_comments', 'wp_commentmeta', array( 0, 'x' ) ) );
	}

	public function test_recount_per_scope() {
		$count = '(SELECT COUNT(*) FROM `wp_comments` WHERE `wp_comments`.comment_post_ID = `wp_posts`.ID AND `wp_comments`.comment_approved = %s)';

		$this->assertNull( Purge::recount( 'wp_posts', 'spam', array(), 'wp_comments' ) );
		$this->assertSame(
			array( "UPDATE `wp_posts` SET comment_count = {$count} WHERE comment_count <> %d", array( '1', 0 ) ),
			Purge::recount( 'wp_posts', 'all', array(), 'wp_comments' )
		);
		$this->assertSame(
			array( "UPDATE `wp_posts` SET comment_count = {$count} WHERE post_type IN (%s)", array( '1', 'page' ) ),
			Purge::recount( 'wp_posts', 'post_types', array( 'page' ), 'wp_comments' )
		);
		$this->assertNull( Purge::recount( 'wp_posts', 'post_types', array(), 'wp_comments' ) );
	}

	public function test_comment_types_are_cleaned() {
		$this->assertSame( Purge::COMMENT_TYPES, Purge::comment_types( null ) );
		$this->assertSame( Purge::COMMENT_TYPES, Purge::comment_types( array() ) );
		$this->assertSame( Purge::COMMENT_TYPES, Purge::comment_types( array( "x' OR 1=1 --", 42 ) ) );
		$this->assertSame( array( 'comment', '' ), Purge::comment_types( array( 'comment', '', 'comment', str_repeat( 'a', 21 ) ) ) );
	}

	public function test_count_query_uses_the_same_conditions_as_the_delete() {
		foreach ( array( array( 'spam', array() ), array( 'all', array() ), array( 'post_types', array( 'page' ) ) ) as $case ) {
			list( $select, $select_args ) = Purge::select_batch( 'wp_comments', 'wp_posts', $case[0], $case[1], 10 );
			list( $count, $count_args )   = Purge::count_query( 'wp_comments', 'wp_posts', $case[0], $case[1] );

			$this->assertStringStartsWith( 'SELECT COUNT(*) FROM ', $count );
			$where = substr( $count, strlen( 'SELECT COUNT(*) FROM ' ) );
			$this->assertStringContainsString( $where . ' ORDER BY', $select );
			$this->assertSame( $count_args, array_slice( $select_args, 0, -1 ) );
		}
	}

	public function test_placeholders_and_ids() {
		$this->assertSame( '%s, %s, %s', Purge::placeholders( 3, '%s' ) );
		$this->assertSame( '%d', Purge::placeholders( 0, '%d' ) );
		$this->assertSame( array( 5, 9 ), Purge::ids( array( '5', 9, 5, null, 'abc' ) ) );
	}
}
