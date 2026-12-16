<?php
/**
 * Admin bar node tests.
 *
 * @package AsimSaleem\DisableComments
 */

namespace AsimSaleem\DisableComments\Tests\Unit;

use AsimSaleem\DisableComments\AdminBarNodes;
use PHPUnit\Framework\TestCase;

final class AdminBarNodesTest extends TestCase {

	/**
	 * Node IDs of a two-site network.
	 *
	 * @return string[]
	 */
	private function nodes() {
		return array( 'wp-logo', 'comments', 'new-content', 'blog-1', 'blog-1-c', 'blog-1-n', 'blog-12', 'blog-12-c', 'blog-12-comments' );
	}

	public function test_single_site_removes_only_the_bubble_and_own_item() {
		$this->assertSame( array( 'comments', 'blog-1-c' ), AdminBarNodes::to_remove( $this->nodes(), 1, false ) );
	}

	public function test_does_not_confuse_site_ids_with_the_same_prefix() {
		$this->assertSame( array( 'comments', 'blog-12-c' ), AdminBarNodes::to_remove( $this->nodes(), 12, false ) );
	}

	public function test_forced_network_removes_the_item_for_every_site() {
		$this->assertSame( array( 'comments', 'blog-1-c', 'blog-12-c' ), AdminBarNodes::to_remove( $this->nodes(), 1, true ) );
	}

	public function test_empty_bar_and_odd_ids() {
		$this->assertSame( array(), AdminBarNodes::to_remove( array(), 1, true ) );
		$this->assertSame( array(), AdminBarNodes::to_remove( array( 5, null, 'blog--c' ), 1, true ) );
	}
}
