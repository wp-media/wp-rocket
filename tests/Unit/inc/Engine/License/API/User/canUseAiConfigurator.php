<?php

namespace WP_Rocket\Tests\Unit\inc\Engine\License\API\User;

use Brain\Monkey\Functions;
use WP_Rocket\Engine\License\API\User;
use WP_Rocket\Engine\License\API\UserClient;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\License\API\User::can_use_ai_configurator
 *
 * @group License
 */
class CanUseAiConfigurator extends TestCase {
	/**
	 * Checks the answer for each kind of user data.
	 *
	 * @dataProvider configTestData
	 *
	 * @param mixed $data     User data.
	 * @param bool  $expected Expected answer.
	 * @param bool  $rejected Whether the licence server rejected the licence.
	 */
	public function testShouldReturnExpected( $data, $expected, $rejected = false ) {
		Functions\expect( 'get_transient' )
			->with( UserClient::LICENCE_REJECTED_TRANSIENT )
			->andReturn( $rejected ? 1 : false );

		$user = new User( $data );

		$this->assertSame(
			$expected,
			$user->can_use_ai_configurator()
		);
	}
}
