<?php
/**
 * Stand-ins for REST requests: comment 10 is on a post, comment 20 on a page.
 *
 * @package AsimSaleem\DisableComments
 */

if ( ! class_exists( 'WP_Error' ) ) {
	class WP_Error {
		public $code;
		public $data;

		public function __construct( $code = '', $message = '', $data = null ) {
			$this->code = $code;
			$this->data = $data;
		}
	}
}

if ( ! class_exists( 'WP_REST_Request' ) ) {
	class WP_REST_Request {
		private $method;
		private $route;

		public function __construct( $method, $route ) {
			$this->method = $method;
			$this->route  = $route;
		}

		public function get_method() {
			return $this->method;
		}

		public function get_route() {
			return $this->route;
		}
	}
}

if ( ! function_exists( 'get_comment' ) ) {
	function get_comment( $id ) {
		$posts = array(
			10 => 1,
			20 => 2,
		);
		return isset( $posts[ $id ] ) ? (object) array( 'comment_post_ID' => $posts[ $id ] ) : null;
	}
}

if ( ! function_exists( 'get_post' ) ) {
	function get_post( $id = null ) {
		$types = array(
			1 => 'post',
			2 => 'page',
		);
		return isset( $types[ $id ] ) ? (object) array( 'post_type' => $types[ $id ] ) : null;
	}
}

if ( ! function_exists( '__' ) ) {
	function __( $text, $domain = 'default' ) {
		return $text;
	}
}
