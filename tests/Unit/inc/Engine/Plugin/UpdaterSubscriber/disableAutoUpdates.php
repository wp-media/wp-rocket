<?php

namespace WP_Rocket\Tests\Unit\inc\Engine\Plugin\UpdaterSubscriber;

use Brain\Monkey\Filters;
use Mockery;
use WP_Rocket\Engine\Plugin\RenewalNotice;
use WP_Rocket\Engine\Plugin\UpdaterSubscriber;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\Plugin\UpdaterSubscriber::disable_auto_updates
 *
 * @group Plugin
 */
class Test_DisableAutoUpdates extends TestCase {
	private $subscriber;

	protected function setUp(): void {
		parent::setUp();

		$this->subscriber = new UpdaterSubscriber(
			Mockery::mock( RenewalNotice::class ),
			[
				'plugin_file'    => 'wp-rocket/wp-rocket.php',
				'plugin_version' => '3.0',
				'vendor_url'     => 'https://wp-rocket.me',
			]
		);
	}

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		if ( $config['applied'] ) {
			Filters\expectApplied( 'rocket_enable_auto_updates' )->once()->andReturn( $config['filter'] );
		} else {
			Filters\expectApplied( 'rocket_enable_auto_updates' )->never();
		}

		$this->assertSame( $expected, $this->subscriber->disable_auto_updates( $config['update'], $config['item'] ) );
	}
}
