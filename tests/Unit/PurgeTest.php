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

		$this->assertSame( 'SELECT comment_ID, comment_post_ID FROM `wp_comments` WHERE comment_approved = %s ORDER BY comment_ID LIMIT %d', $sql );
		$this->assertSame( array( 'spam', 100 ), $args );
	}

	public function test_select_all_batch() {
		list( $sql, $args ) = Purge::select_batch( 'wp_2_comments', 'wp_2_posts', 'all', array( 'page' ), 0 );

		$this->assertSame( 'SELECT comment_ID, comment_post_ID FROM `wp_2_comments` ORDER BY comment_ID LIMIT %d', $sql );
		$this->assertSame( array( 1 ), $args );
	}

	public function test_select_post_types_batch_joins_posts() {
		list( $sql, $args ) = Purge::select_batch( 'wp_comments', 'wp_posts', 'post_types', array( 'page', 'product' ), 500 );

		$this->assertSame(
			'SELECT c.comment_ID, c.comment_post_ID FROM `wp_comments` c INNER JOIN `wp_posts` p ON p.ID = c.comment_post_ID WHERE p.post_type IN (%s, %s) ORDER BY c.comment_ID LIMIT %d',
			$sql
		);
		$this->assertSame( array( 'page', 'product', 500 ), $args );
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
		$this->assertNull( Purge::recount( 'wp_posts', 'spam', array() ) );
		$this->assertSame(
			array( 'UPDATE `wp_posts` SET comment_count = 0 WHERE comment_count <> %d', array( 0 ) ),
			Purge::recount( 'wp_posts', 'all', array() )
		);
		$this->assertSame(
			array( 'UPDATE `wp_posts` SET comment_count = 0 WHERE post_type IN (%s)', array( 'page' ) ),
			Purge::recount( 'wp_posts', 'post_types', array( 'page' ) )
		);
		$this->assertNull( Purge::recount( 'wp_posts', 'post_types', array() ) );
	}

	public function test_placeholders_and_ids() {
		$this->assertSame( '%s, %s, %s', Purge::placeholders( 3, '%s' ) );
		$this->assertSame( '%d', Purge::placeholders( 0, '%d' ) );
		$this->assertSame( array( 5, 9 ), Purge::ids( array( '5', 9, 5, null, 'abc' ) ) );
	}
}
