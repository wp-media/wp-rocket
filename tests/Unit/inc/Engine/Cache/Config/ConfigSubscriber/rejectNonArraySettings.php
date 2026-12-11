<?php

namespace WP_Rocket\Tests\Unit\inc\Engine\Cache\Config\ConfigSubscriber;

use Mockery;
use WP_Rocket\Admin\Options;
use WP_Rocket\Admin\Options_Data;
use WP_Rocket\Engine\Cache\Config\ConfigSubscriber;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\Cache\Config\ConfigSubscriber::reject_non_array_settings
 *
 * @group Config
 */
class Test_RejectNonArraySettings extends TestCase {
	private $config_subscriber;

	public function setUp(): void {
		parent::setUp();

		$this->config_subscriber = new ConfigSubscriber( Mockery::mock( Options_Data::class ), Mockery::mock( Options::class ) );
	}

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnOldValueWhenNewValueIsNotAnArray( $config, $expected ) {
		$this->assertSame(
			$expected,
			$this->config_subscriber->reject_non_array_settings( $config['value'], $config['old_value'] )
		);
	}

	public function testShouldReturnNewValueWhenArray() {
		$this->assertSame(
			[ 'cdn' => 0 ],
			$this->config_subscriber->reject_non_array_settings( [ 'cdn' => 0 ], [ 'cdn' => 1 ] )
		);
	}
}
