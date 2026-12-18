<?php
/**
 * REST rule tests.
 *
 * @package AsimSaleem\DisableComments
 */

namespace AsimSaleem\DisableComments\Tests\Unit;

use AsimSaleem\DisableComments\RestRules;
use PHPUnit\Framework\TestCase;

final class RestRulesTest extends TestCase {

	public function test_detects_comment_routes() {
		$this->assertTrue( RestRules::is_comment_route( '/wp/v2/comments' ) );
		$this->assertTrue( RestRules::is_comment_route( '/wp/v2/comments/(?P<id>[\d]+)' ) );
		$this->assertTrue( RestRules::is_comment_route( 'wp/v2/comments' ) );
		$this->assertTrue( RestRules::is_comment_route( '/WP/V2/Comments' ) );
	}

	public function test_ignores_other_routes() {
		$this->assertFalse( RestRules::is_comment_route( '/wp/v2/posts' ) );
		$this->assertFalse( RestRules::is_comment_route( '/wp/v2/commentsextra' ) );
		$this->assertFalse( RestRules::is_comment_route( '/my-plugin/v1/comments' ) );
		$this->assertFalse( RestRules::is_comment_route( '/' ) );
		$this->assertFalse( RestRules::is_comment_route( null ) );
	}

	public function test_filter_endpoints_removes_only_comment_routes() {
		$endpoints = array(
			'/'                             => array( 'index' ),
			'/wp/v2/posts'                  => array( 'posts' ),
			'/wp/v2/comments'               => array( 'list' ),
			'/wp/v2/comments/(?P<id>[\d]+)' => array( 'single' ),
			'/wc/v3/products/reviews'       => array( 'reviews' ),
		);

		$this->assertSame(
			array( '/', '/wp/v2/posts', '/wc/v3/products/reviews' ),
			array_keys( RestRules::filter_endpoints( $endpoints ) )
		);
	}

	public function test_filter_endpoints_passes_through_non_arrays() {
		$this->assertNull( RestRules::filter_endpoints( null ) );
		$this->assertSame( array(), RestRules::filter_endpoints( array() ) );
	}

	public function test_exclude_post_types_limits_the_query_to_open_post_types() {
		$args = RestRules::exclude_post_types( array( 'number' => 10 ), array( 'page', 'attachment' ), array( 'post', 'page', 'attachment', 'product' ) );
		// WP_Comment_Query ignores "post_type__not_in"; only "post_type" filters by post type.
		$this->assertArrayNotHasKey( 'post_type__not_in', $args );
		$this->assertSame( array( 'post', 'product' ), $args['post_type'] );
		$this->assertSame( 10, $args['number'] );
	}

	public function test_exclude_post_types_narrows_an_existing_post_type() {
		$available = array( 'post', 'page', 'product' );
		$this->assertSame( array( 'product' ), RestRules::exclude_post_types( array( 'post_type' => array( 'page', 'product' ) ), array( 'page' ), $available )['post_type'] );
		$this->assertSame( array( 'post' ), RestRules::exclude_post_types( array( 'post_type' => 'post,page' ), array( 'page' ), $available )['post_type'] );
		$this->assertSame( array( 'post', 'product' ), RestRules::exclude_post_types( array( 'post_type' => 'any' ), array( 'page' ), $available )['post_type'] );
	}

	public function test_exclude_post_types_matches_nothing_when_no_post_type_is_left() {
		$args = RestRules::exclude_post_types( array( 'post_type' => 'page' ), array( 'page' ), array( 'post', 'page' ) );
		$this->assertArrayNotHasKey( 'post_type', $args );
		$this->assertSame( array( 0 ), $args['comment__in'] );

		$args = RestRules::exclude_post_types( array(), array( 'post', 'page' ), array( 'post', 'page' ) );
		$this->assertSame( array( 0 ), $args['comment__in'] );
	}

	public function test_exclude_post_types_with_nothing_disabled_changes_nothing() {
		$this->assertSame( array( 'number' => 5 ), RestRules::exclude_post_types( array( 'number' => 5 ), array(), array( 'post' ) ) );
	}
}
