<?php
/**
 * Closes comments and pings, and hides existing comments.
 *
 * @package AsimSaleem\DisableComments
 */

namespace AsimSaleem\DisableComments;

defined( 'ABSPATH' ) || exit;

/**
 * Front-end and editor behaviour for disabled post types.
 */
final class Comments {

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

		// After every post type is registered, including late ones from themes.
		add_action( 'wp_loaded', array( $this, 'remove_post_type_support' ) );

		add_filter( 'comments_open', array( $this, 'filter_open' ), 20, 2 );
		add_filter( 'pings_open', array( $this, 'filter_open' ), 20, 2 );
		add_action( 'wp_enqueue_scripts', array( $this, 'dequeue_reply_script' ), 100 );

		if ( $this->policy->hides_existing() ) {
			add_filter( 'comments_array', array( $this, 'filter_comments_array' ), 20, 2 );
			add_filter( 'get_comments_number', array( $this, 'filter_comments_number' ), 20, 2 );
			add_filter( 'comments_template', array( $this, 'filter_template' ), 20 );
		}

		if ( $this->policy->is_everywhere() ) {
			// New posts start closed, even if another plugin reads the options directly.
			add_filter( 'pre_option_default_comment_status', array( $this, 'closed' ) );
			add_filter( 'pre_option_default_ping_status', array( $this, 'closed' ) );
			add_filter( 'pre_option_default_pingback_flag', '__return_zero' );
		}
	}

	/**
	 * Remove "comments" and "trackbacks" support, which also removes the
	 * Discussion and Comments boxes in the editor and the Comments column.
	 *
	 * @return void
	 */
	public function remove_post_type_support() {
		foreach ( get_post_types() as $post_type ) {
			if ( Plugin::disabled_for( $this->policy, $post_type ) ) {
				remove_post_type_support( $post_type, 'comments' );
				remove_post_type_support( $post_type, 'trackbacks' );
			}
		}
	}

	/**
	 * Close comments and pings on disabled post types.
	 *
	 * @param bool              $open    Whether the post is open.
	 * @param int|\WP_Post|null $post_id Post ID or object.
	 * @return bool
	 */
	public function filter_open( $open, $post_id = null ) {
		if ( ! $open ) {
			return false;
		}
		return ! Plugin::disabled_for_post( $this->policy, $post_id );
	}

	/**
	 * Hide already approved comments.
	 *
	 * @param array $comments Comments for the post.
	 * @param int   $post_id  Post ID.
	 * @return array
	 */
	public function filter_comments_array( $comments, $post_id = 0 ) {
		return Plugin::disabled_for_post( $this->policy, $post_id ) ? array() : $comments;
	}

	/**
	 * Report zero comments, so themes skip the "3 comments" links.
	 *
	 * @param string|int $count   Number of comments.
	 * @param int        $post_id Post ID.
	 * @return string|int
	 */
	public function filter_comments_number( $count, $post_id = 0 ) {
		return Plugin::disabled_for_post( $this->policy, $post_id ) ? 0 : $count;
	}

	/**
	 * Swap the theme's comments.php for an empty file.
	 *
	 * @param string $template Template path.
	 * @return string
	 */
	public function filter_template( $template ) {
		return Plugin::disabled_for_post( $this->policy ) ? WPDC_DIR . 'templates/comments-empty.php' : $template;
	}

	/**
	 * The threaded reply script is useless without a comment form.
	 *
	 * @return void
	 */
	public function dequeue_reply_script() {
		if ( is_singular() && Plugin::disabled_for_post( $this->policy, get_queried_object_id() ) ) {
			wp_dequeue_script( 'comment-reply' );
		}
	}

	/**
	 * Option value for "closed".
	 *
	 * @return string
	 */
	public function closed() {
		return 'closed';
	}
}
