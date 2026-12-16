<?php

namespace WP_Rocket\Tests\Unit\inc\Engine\Plugin\UpdaterSubscriber;

use Mockery;
use WP_Rocket\Engine\Plugin\RenewalNotice;
use WP_Rocket\Engine\Plugin\UpdaterSubscriber;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\Plugin\UpdaterSubscriber::maybe_add_rocket_update_data
 *
 * @group Plugin
 */
class Test_MaybeAddRocketUpdateData extends TestCase {
	private $subscriber;

	protected function setUp(): void {
		parent::setUp();

		$this->subscriber = Mockery::mock(
			UpdaterSubscriber::class . '[get_cached_latest_version_data]',
			[
				Mockery::mock( RenewalNotice::class ),
				[
					'plugin_file'    => 'wp-rocket/wp-rocket.php',
					'plugin_version' => '3.0',
					'vendor_url'     => 'https://wp-rocket.me',
				],
			]
		);
	}

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->subscriber->shouldReceive( 'get_cached_latest_version_data' )->once()->andReturn( $config['remote'] );

		$result = $this->subscriber->maybe_add_rocket_update_data( $config['transient'] );

		if ( is_object( $expected ) ) {
			$this->assertEquals( $expected, $result );
			return;
		}

		$this->assertEquals( $expected, (array) $result );
	}
}
