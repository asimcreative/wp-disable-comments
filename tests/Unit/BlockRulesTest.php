<?php
/**
 * Block rule tests.
 *
 * @package AsimSaleem\DisableComments
 */

namespace AsimSaleem\DisableComments\Tests\Unit;

use AsimSaleem\DisableComments\BlockRules;
use PHPUnit\Framework\TestCase;

final class BlockRulesTest extends TestCase {

	public function test_unrelated_blocks_always_render() {
		$this->assertFalse( BlockRules::should_skip_render( 'core/paragraph', true, true, true ) );
		$this->assertFalse( BlockRules::should_skip_render( null, true, true, true ) );
	}

	public function test_comment_form_is_dropped_on_disabled_posts() {
		$this->assertTrue( BlockRules::should_skip_render( 'core/post-comments-form', false, true, false ) );
		$this->assertFalse( BlockRules::should_skip_render( 'core/post-comments-form', false, false, true ) );
	}

	public function test_comment_list_follows_hide_existing() {
		$this->assertTrue( BlockRules::should_skip_render( 'core/comments', true, true, true ) );
		$this->assertFalse( BlockRules::should_skip_render( 'core/comments', true, true, false ) );
		$this->assertTrue( BlockRules::should_skip_render( 'core/post-comments-count', false, true, true ) );
	}

	public function test_latest_comments_only_goes_when_disabled_everywhere() {
		$this->assertTrue( BlockRules::should_skip_render( 'core/latest-comments', true, false, true ) );
		$this->assertFalse( BlockRules::should_skip_render( 'core/latest-comments', false, true, true ) );
		$this->assertFalse( BlockRules::should_skip_render( 'core/latest-comments', true, true, false ) );
	}

	public function test_block_lists_cover_core_comment_blocks() {
		$this->assertContains( 'core/comments', BlockRules::post_blocks() );
		$this->assertContains( 'core/post-comments-form', BlockRules::post_blocks() );
		$this->assertSame( array( 'core/latest-comments' ), BlockRules::site_blocks() );
	}

	public function test_is_comment_block() {
		$this->assertTrue( BlockRules::is_comment_block( 'core/comments' ) );
		$this->assertTrue( BlockRules::is_comment_block( 'core/latest-comments' ) );
		$this->assertFalse( BlockRules::is_comment_block( 'core/comment-template' ) );
		$this->assertFalse( BlockRules::is_comment_block( 'core/paragraph' ) );
		$this->assertFalse( BlockRules::is_comment_block( array() ) );
	}

	public function test_inserter_is_hidden_when_disabled_everywhere() {
		$args = BlockRules::filter_block_args( array( 'supports' => array( 'html' => false ) ), 'core/latest-comments', true );
		$this->assertSame(
			array(
				'html'     => false,
				'inserter' => false,
			),
			$args['supports']
		);

		$args = BlockRules::filter_block_args( array(), 'core/comments', true );
		$this->assertFalse( $args['supports']['inserter'] );
	}

	public function test_inserter_is_untouched_otherwise() {
		$args = array( 'supports' => array( 'html' => false ) );
		$this->assertSame( $args, BlockRules::filter_block_args( $args, 'core/latest-comments', false ) );
		$this->assertSame( $args, BlockRules::filter_block_args( $args, 'core/paragraph', true ) );
		$this->assertNull( BlockRules::filter_block_args( null, 'core/comments', true ) );
	}
}
