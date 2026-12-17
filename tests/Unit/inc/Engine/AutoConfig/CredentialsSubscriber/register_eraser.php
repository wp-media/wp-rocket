<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\CredentialsSubscriber;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\CredentialsSubscriber::register_eraser
 *
 * @group AutoConfig
 */
class RegisterEraser extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->credentials->shouldReceive( 'register_eraser' )->once()->with( $config['erasers'] )->andReturn( $config['delegate_returns'] );

		$this->assertSame( $expected, $this->subscriber->register_eraser( $config['erasers'] ) );
	}
}
