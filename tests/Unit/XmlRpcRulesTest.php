<?php
/**
 * XML-RPC rule tests.
 *
 * @package AsimSaleem\DisableComments
 */

namespace AsimSaleem\DisableComments\Tests\Unit;

use AsimSaleem\DisableComments\XmlRpcRules;
use PHPUnit\Framework\TestCase;

final class XmlRpcRulesTest extends TestCase {

	/**
	 * A slice of the real method map.
	 *
	 * @return array<string, string>
	 */
	private function methods() {
		return array(
			'wp.getPosts'                      => 'this:wp_getPosts',
			'wp.newPost'                       => 'this:wp_newPost',
			'wp.newComment'                    => 'this:wp_newComment',
			'wp.getComments'                   => 'this:wp_getComments',
			'wp.getCommentStatusList'          => 'this:wp_getCommentStatusList',
			'pingback.ping'                    => 'this:pingback_ping',
			'pingback.extensions.getPingbacks' => 'this:pingback_extensions_getPingbacks',
			'metaWeblog.newPost'               => 'this:mw_newPost',
			'demo.sayHello'                    => 'this:sayHello',
		);
	}

	public function test_removes_pingback_and_comment_methods() {
		$filtered = XmlRpcRules::filter_methods( $this->methods() );

		$this->assertSame( array( 'wp.getPosts', 'wp.newPost', 'metaWeblog.newPost', 'demo.sayHello' ), array_keys( $filtered ) );
	}

	public function test_publishing_methods_keep_their_callbacks() {
		$filtered = XmlRpcRules::filter_methods( $this->methods() );
		$this->assertSame( 'this:wp_newPost', $filtered['wp.newPost'] );
	}

	public function test_method_lists_do_not_overlap() {
		$this->assertSame( array(), array_intersect( XmlRpcRules::pingback_methods(), XmlRpcRules::comment_methods() ) );
		$this->assertContains( 'pingback.ping', XmlRpcRules::pingback_methods() );
		$this->assertContains( 'wp.newComment', XmlRpcRules::comment_methods() );
	}

	public function test_non_arrays_pass_through() {
		$this->assertNull( XmlRpcRules::filter_methods( null ) );
		$this->assertSame( 'x', XmlRpcRules::filter_headers( 'x' ) );
	}

	public function test_removes_x_pingback_header_in_any_case() {
		$headers = array(
			'Content-Type' => 'text/html; charset=UTF-8',
			'X-Pingback'   => 'https://example.com/xmlrpc.php',
			'x-pingback'   => 'https://example.com/xmlrpc.php',
			'Link'         => '<https://example.com/wp-json/>; rel="https://api.w.org/"',
		);

		$this->assertSame( array( 'Content-Type', 'Link' ), array_keys( XmlRpcRules::filter_headers( $headers ) ) );
	}

	public function test_headers_without_pingback_are_unchanged() {
		$headers = array( 'Content-Type' => 'text/html' );
		$this->assertSame( $headers, XmlRpcRules::filter_headers( $headers ) );
	}
}
