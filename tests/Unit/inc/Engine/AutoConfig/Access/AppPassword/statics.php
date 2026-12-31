<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Access\AppPassword;

use Brain\Monkey\Functions;
use WP_Rocket\Engine\AutoConfig\Access\AppPassword;
use WP_Rocket\Tests\Unit\TestCase as UnitTestCase;

/**
 * Test class covering the static helpers of \WP_Rocket\Engine\AutoConfig\Access\AppPassword
 *
 * @group AutoConfig
 */
class Statics extends UnitTestCase {
	/**
	 * Allows the run route of each of the six abilities, and nothing else.
	 */
	public function testShouldGiveTheSixRunRoutes() {
		$this->assertSame(
			[
				'/wp-abilities/v1/abilities/wp-rocket/get-options/run',
				'/wp-abilities/v1/abilities/wp-rocket/set-option/run',
				'/wp-abilities/v1/abilities/wp-rocket/clear-url-cache/run',
				'/wp-abilities/v1/abilities/wp-rocket/clear-website-cache/run',
				'/wp-abilities/v1/abilities/wp-rocket/get-cache-health/run',
				'/wp-abilities/v1/abilities/wp-rocket/rucss-fast-lane/run',
			],
			AppPassword::allowed_routes()
		);
	}

	/**
	 * A password expires after one hour.
	 *
	 * @dataProvider provideAges
	 *
	 * @param int|null $age      Seconds since the creation, null for no creation time.
	 * @param bool     $expected Whether it has expired.
	 */
	public function testShouldTellWhenAPasswordExpired( $age, $expected ) {
		$item = null === $age ? [] : [ 'created' => time() - $age ];

		$this->assertSame( $expected, AppPassword::is_expired( $item ) );
	}

	/**
	 * Ages and their answer.
	 *
	 * @return array
	 */
	public function provideAges() {
		return [
			'new'              => [ 0, false ],
			'a second before'  => [ 3599, false ],
			'exactly one hour' => [ 3600, true ],
			'older'            => [ 7200, true ],
			'no creation time' => [ null, true ],
		];
	}

	/**
	 * The meta key is the same on a single site and has the site on a network.
	 *
	 * @dataProvider provideKeys
	 *
	 * @param bool   $multisite Whether the site is on a network.
	 * @param string $expected  Meta key.
	 */
	public function testShouldGiveTheMetaKeyOfTheSite( $multisite, $expected ) {
		Functions\when( 'is_multisite' )->justReturn( $multisite );
		Functions\when( 'get_current_blog_id' )->justReturn( 4 );

		$this->assertSame( $expected, AppPassword::meta_key() );
	}

	/**
	 * Sites and their key.
	 *
	 * @return array
	 */
	public function provideKeys() {
		return [
			'single site' => [ false, 'rocket_auto_config_password_uuid' ],
			'multisite'   => [ true, 'rocket_auto_config_password_uuid@4' ],
		];
	}
}
