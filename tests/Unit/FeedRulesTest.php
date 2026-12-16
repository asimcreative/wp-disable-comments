<?php
/**
 * Feed redirect tests.
 *
 * @package AsimSaleem\DisableComments
 */

namespace AsimSaleem\DisableComments\Tests\Unit;

use AsimSaleem\DisableComments\FeedRules;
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
}
