<?php
/**
 * REST API integration.
 *
 * @package AsimSaleem\DisableComments
 */

namespace AsimSaleem\DisableComments;

defined( 'ABSPATH' ) || exit;

/**
 * Removes or filters the core comments endpoints.
 */
final class Rest {

	/**
	 * Policy.
	 *
	 * @var Policy
	 */
	private $policy;

	/**
	 * Constructor.
	 *
	 * @param Policy $policy Policy.
	 */
	public function __construct( Policy $policy ) {
		$this->policy = $policy;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		if ( ! $this->policy->is_active() ) {
			return;
		}

		if ( $this->policy->removes_rest_routes() ) {
			add_filter( 'rest_endpoints', array( RestRules::class, 'filter_endpoints' ) );
		}

		if ( $this->policy->filters_rest_queries() ) {
			add_filter( 'rest_comment_query', array( $this, 'filter_query' ) );
			add_filter( 'rest_request_before_callbacks', array( $this, 'hide_single' ), 10, 3 );
		}

		// Belt and braces: closed posts already refuse new comments, but a
		// plugin forcing comments_open() back on must not reopen the REST route.
		add_filter( 'rest_pre_insert_comment', array( $this, 'reject_insert' ) );
	}

	/**
	 * Hide comments on disabled post types from GET /wp/v2/comments.
	 *
	 * @param array $args Query arguments.
	 * @return array
	 */
	public function filter_query( $args ) {
		$available = array_values( get_post_types() );
		return RestRules::exclude_post_types(
			is_array( $args ) ? $args : array(),
			Plugin::disabled_post_types( $this->policy, $available ),
			$available
		);
	}

	/**
	 * Hide one comment on a disabled post type from GET /wp/v2/comments/{id},
	 * which does not run the comments query. Editing and deleting still work.
	 *
	 * @param mixed            $response Response so far, normally null.
	 * @param array            $handler  Matched route handler.
	 * @param \WP_REST_Request $request  Request.
	 * @return mixed
	 */
	public function hide_single( $response, $handler, $request ) {
		if ( ! in_array( $request->get_method(), array( 'GET', 'HEAD' ), true ) ) {
			return $response;
		}
		$comment_id = RestRules::comment_id_from_route( $request->get_route() );
		$comment    = $comment_id ? get_comment( $comment_id ) : null;
		if ( ! $comment || ! Plugin::disabled_for_post( $this->policy, (int) $comment->comment_post_ID ) ) {
			return $response;
		}
		return new \WP_Error(
			'rest_comment_invalid_id',
			__( 'Invalid comment ID.', 'wp-disable-comments' ),
			array( 'status' => 404 )
		);
	}

	/**
	 * Refuse to create comments on disabled post types.
	 *
	 * @param array|\WP_Error $prepared Prepared comment, or an error.
	 * @return array|\WP_Error
	 */
	public function reject_insert( $prepared ) {
		if ( is_wp_error( $prepared ) || ! is_array( $prepared ) ) {
			return $prepared;
		}
		$post_id = isset( $prepared['comment_post_ID'] ) ? (int) $prepared['comment_post_ID'] : 0;
		if ( $post_id && Plugin::disabled_for_post( $this->policy, $post_id ) ) {
			return new \WP_Error(
				'wpdc_comments_disabled',
				__( 'Comments are disabled on this site.', 'wp-disable-comments' ),
				array( 'status' => 403 )
			);
		}
		return $prepared;
	}
}
