<?php
/**
 * Feed redirect tests.
 *
 * @package AsimSaleem\DisableComments
 */

namespace AsimSaleem\DisableComments\Tests\Unit;

use AsimSaleem\DisableComments\FeedRules;
use AsimSaleem\DisableComments\Feeds;
use AsimSaleem\DisableComments\Policy;
use AsimSaleem\DisableComments\Settings;
use PHPUnit\Framework\TestCase;

final class FeedRulesTest extends TestCase {

	const HOME = 'https://example.com/';
	const POST = 'https://example.com/hello-world/';

	public function test_post_feed_on_disabled_type_goes_to_the_post() {
		$this->assertSame( self::POST, FeedRules::redirect_target( true, true, false, self::POST, self::HOME ) );
	}

	public function test_post_feed_without_permalink_goes_home() {
		$this->assertSame( self::HOME, FeedRules::redirect_target( true, true, true, '', self::HOME ) );
	}

	public function test_post_feed_on_open_type_is_served() {
		$this->assertNull( FeedRules::redirect_target( true, false, true, self::POST, self::HOME ) );
	}

	public function test_site_feed_goes_home_when_removed() {
		$this->assertSame( self::HOME, FeedRules::redirect_target( false, false, true, '', self::HOME ) );
	}

	public function test_site_feed_is_served_when_some_types_are_open() {
		$this->assertNull( FeedRules::redirect_target( false, false, false, '', self::HOME ) );
	}

	public function test_site_feed_condition_has_a_placeholder_for_every_disabled_type() {
		$this->assertSame( ' AND wp_posts.post_type NOT IN (%s, %s)', FeedRules::exclude_clause( 'wp_posts', array( 'page', 'attachment' ) ) );
		$this->assertSame( '', FeedRules::exclude_clause( 'wp_posts', array() ) );
	}

	public function test_site_feed_leaves_out_disabled_types() {
		require_once dirname( __DIR__ ) . '/stubs/hook-stubs.php';
		$GLOBALS['wpdc_test_filters'] = array();
		$previous                     = isset( $GLOBALS['wpdb'] ) ? $GLOBALS['wpdb'] : null;
		$GLOBALS['wpdb']              = new class() {
			public $posts = 'wp_posts';

			public function prepare( $sql, $args ) {
				return vsprintf( str_replace( '%s', "'%s'", $sql ), $args );
			}
		};

		( new Feeds( new Policy( Settings::from_storage( array( 'mode' => 'post_types', 'post_types' => array( 'page' ) ) ) ) ) )->register();
		$hooks = $GLOBALS['wpdc_test_filters'];
		$this->assertArrayHasKey( 'comment_feed_where', $hooks );

		$site = call_user_func( $hooks['comment_feed_where'], "WHERE comment_approved = '1'", (object) array( 'is_singular' => false ) );
		$post = call_user_func( $hooks['comment_feed_where'], 'WHERE comment_post_ID = 1', (object) array( 'is_singular' => true ) );

		$GLOBALS['wpdb'] = $previous;

		$this->assertSame( "WHERE comment_approved = '1' AND wp_posts.post_type NOT IN ('page')", $site );
		$this->assertSame( 'WHERE comment_post_ID = 1', $post );
	}
}
