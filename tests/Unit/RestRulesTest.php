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

	public function test_exclude_post_types_adds_exclusions() {
		$args = RestRules::exclude_post_types( array( 'number' => 10 ), array( 'page', 'attachment' ) );
		$this->assertSame( array( 'page', 'attachment' ), $args['post_type__not_in'] );
		$this->assertSame( 10, $args['number'] );
	}

	public function test_exclude_post_types_keeps_existing_exclusions() {
		$args = RestRules::exclude_post_types( array( 'post_type__not_in' => 'product' ), array( 'page', 'product' ) );
		$this->assertSame( array( 'product', 'page' ), $args['post_type__not_in'] );
	}

	public function test_exclude_post_types_with_nothing_disabled_changes_nothing() {
		$this->assertSame( array( 'number' => 5 ), RestRules::exclude_post_types( array( 'number' => 5 ), array() ) );
	}
}
