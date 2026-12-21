<?php
/**
 * Comment widgets and blocks.
 *
 * @package AsimSaleem\DisableComments
 */

namespace AsimSaleem\DisableComments;

defined( 'ABSPATH' ) || exit;

/**
 * Removes the Recent Comments widget and quiets the core comment blocks.
 */
final class Widgets {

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

		if ( $this->policy->is_everywhere() ) {
			add_action( 'widgets_init', array( $this, 'unregister_widgets' ), 20 );
			add_filter( 'show_recent_comments_widget_style', '__return_false' );
			add_filter( 'register_block_type_args', array( $this, 'filter_block_args' ), 10, 2 );
		}

		if ( $this->policy->filters_comment_lists() ) {
			add_filter( 'widget_comments_args', array( $this, 'filter_list_args' ), 20 );
		}

		add_filter( 'render_block', array( $this, 'filter_render' ), 10, 3 );
	}

	/**
	 * Leave comments on disabled post types out of the Recent Comments widget
	 * and the Latest Comments block. Both build their query with this filter.
	 *
	 * @param array $args WP_Comment_Query arguments.
	 * @return array
	 */
	public function filter_list_args( $args ) {
		$available = array_values( get_post_types() );
		return RestRules::exclude_post_types(
			is_array( $args ) ? $args : array(),
			Plugin::disabled_post_types( $this->policy, $available ),
			$available
		);
	}

	/**
	 * Remove the classic Recent Comments widget.
	 *
	 * @return void
	 */
	public function unregister_widgets() {
		unregister_widget( 'WP_Widget_Recent_Comments' );
	}

	/**
	 * Hide comment blocks from the inserter.
	 *
	 * @param array  $args Block type arguments.
	 * @param string $name Block name.
	 * @return array
	 */
	public function filter_block_args( $args, $name ) {
		return BlockRules::filter_block_args( $args, $name, $this->policy->is_everywhere() );
	}

	/**
	 * Print nothing for comment blocks on disabled posts.
	 *
	 * @param string         $content Rendered block.
	 * @param array          $block   Parsed block.
	 * @param \WP_Block|null $instance Block instance, carrying the post ID in its context.
	 * @return string
	 */
	public function filter_render( $content, $block, $instance = null ) {
		$name = isset( $block['blockName'] ) ? $block['blockName'] : null;
		if ( ! BlockRules::is_comment_block( $name ) ) {
			return $content;
		}

		$post_id = 0;
		if ( $instance instanceof \WP_Block && isset( $instance->context['postId'] ) ) {
			$post_id = (int) $instance->context['postId'];
		}

		$skip = BlockRules::should_skip_render(
			$name,
			$this->policy->is_everywhere(),
			Plugin::disabled_for_post( $this->policy, $post_id ? $post_id : null ),
			$this->policy->hides_existing()
		);

		return $skip ? '' : $content;
	}
}
