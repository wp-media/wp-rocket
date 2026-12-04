<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\CredentialsSubscriber;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\CredentialsSubscriber::revoke
 *
 * @group AutoConfig
 */
class Revoke extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->credentials->shouldReceive( 'revoke' )->once();

		$this->assertSame( $expected, $this->subscriber->revoke() );
	}
}
