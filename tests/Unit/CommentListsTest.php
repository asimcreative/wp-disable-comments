<?php
/**
 * Site-wide comment lists: the Recent Comments widget and the Latest Comments block.
 *
 * @package AsimSaleem\DisableComments
 */

namespace AsimSaleem\DisableComments\Tests\Unit;

use AsimSaleem\DisableComments\Policy;
use AsimSaleem\DisableComments\Settings;
use AsimSaleem\DisableComments\Widgets;
use PHPUnit\Framework\TestCase;

final class CommentListsTest extends TestCase {

	protected function setUp(): void {
		require_once dirname( __DIR__ ) . '/stubs/hook-stubs.php';
		$GLOBALS['wpdc_test_filters'] = array();
	}

	/**
	 * Register the widget hooks for some settings and return the hooks.
	 *
	 * @param array $settings Partial settings.
	 * @return array<string, callable>
	 */
	private function hooks( array $settings ) {
		( new Widgets( new Policy( Settings::from_storage( $settings ) ) ) )->register();
		return $GLOBALS['wpdc_test_filters'];
	}

	public function test_lists_leave_out_disabled_post_types() {
		$hooks = $this->hooks(
			array(
				'mode'       => 'post_types',
				'post_types' => array( 'page' ),
			)
		);

		$this->assertArrayHasKey( 'widget_comments_args', $hooks );
		$this->assertSame(
			array(
				'number'    => 5,
				'status'    => 'approve',
				'post_type' => array( 'post', 'product' ),
			),
			call_user_func(
				$hooks['widget_comments_args'],
				array(
					'number' => 5,
					'status' => 'approve',
				)
			)
		);
	}

	public function test_lists_are_untouched_when_existing_comments_stay_visible() {
		$hooks = $this->hooks(
			array(
				'mode'          => 'post_types',
				'post_types'    => array( 'page' ),
				'hide_existing' => false,
			)
		);

		$this->assertArrayNotHasKey( 'widget_comments_args', $hooks );
	}

	public function test_everywhere_mode_removes_the_lists_instead() {
		$this->assertArrayNotHasKey( 'widget_comments_args', $this->hooks( array( 'mode' => 'everywhere' ) ) );
	}
}
