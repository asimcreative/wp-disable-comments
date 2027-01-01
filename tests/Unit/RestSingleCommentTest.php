<?php
/**
 * Reading one comment through GET /wp/v2/comments/{id}.
 *
 * @package AsimSaleem\DisableComments
 */

namespace AsimSaleem\DisableComments\Tests\Unit;

use AsimSaleem\DisableComments\Policy;
use AsimSaleem\DisableComments\Rest;
use AsimSaleem\DisableComments\Settings;
use PHPUnit\Framework\TestCase;

final class RestSingleCommentTest extends TestCase {

	protected function setUp(): void {
		require_once dirname( __DIR__ ) . '/stubs/hook-stubs.php';
		require_once dirname( __DIR__ ) . '/stubs/rest-stubs.php';
		$GLOBALS['wpdc_test_filters'] = array();
	}

	/**
	 * What a request gets back before the endpoint runs: null to carry on.
	 *
	 * @param string $method HTTP method.
	 * @param string $route  Request route.
	 * @return mixed
	 */
	private function dispatch( $method, $route ) {
		$policy = new Policy(
			Settings::from_storage(
				array(
					'mode'       => 'post_types',
					'post_types' => array( 'page' ),
				)
			)
		);
		( new Rest( $policy ) )->register();

		if ( ! isset( $GLOBALS['wpdc_test_filters']['rest_request_before_callbacks'] ) ) {
			return null;
		}
		$request = new \WP_REST_Request( $method, $route );
		return call_user_func( $GLOBALS['wpdc_test_filters']['rest_request_before_callbacks'], null, array(), $request );
	}

	public function test_comment_on_a_disabled_post_type_is_not_found() {
		foreach ( array( 'GET', 'HEAD' ) as $method ) {
			$response = $this->dispatch( $method, '/wp/v2/comments/20' );

			$this->assertInstanceOf( \WP_Error::class, $response );
			$this->assertSame( 'rest_comment_invalid_id', $response->code );
			$this->assertSame( array( 'status' => 404 ), $response->data );
		}
	}

	public function test_other_requests_carry_on() {
		// A comment on an open post type, an unknown comment and an unrelated route.
		$this->assertNull( $this->dispatch( 'GET', '/wp/v2/comments/10' ) );
		$this->assertNull( $this->dispatch( 'GET', '/wp/v2/comments/99' ) );
		$this->assertNull( $this->dispatch( 'GET', '/wp/v2/posts/20' ) );
		// Moderators can still remove a hidden comment.
		$this->assertNull( $this->dispatch( 'DELETE', '/wp/v2/comments/20' ) );
	}
}
