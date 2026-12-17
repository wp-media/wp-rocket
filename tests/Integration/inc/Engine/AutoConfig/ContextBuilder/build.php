<?php

namespace WP_Rocket\Tests\Integration\inc\Engine\AutoConfig\ContextBuilder;

use WP_Rocket\Engine\AutoConfig\ContextBuilder;
use WP_Rocket\Tests\Integration\TestCase;
use WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\ContextBuilder\ServiceRules;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\ContextBuilder::build with the real WordPress sources.
 *
 * @covers \WP_Rocket\Engine\AutoConfig\ContextBuilder
 *
 * @group AutoConfig
 */
class Test_Build extends TestCase {
	public function set_up() {
		// The suite stubs rocket_get_constant(): it gives this version for WP_ROCKET_VERSION.
		$this->rocket_version = '3.99.1';

		parent::set_up();
	}

	public function tear_down() {
		remove_all_filters( 'option_active_plugins' );
		wp_set_current_user( 0 );

		parent::tear_down();
	}

	public function testShouldBuildAContextTheServiceAccepts() {
		$user_id = $this->factory()->user->create( [ 'role' => 'administrator' ] );

		add_filter(
			'option_active_plugins',
			function () {
				return [ 'wp-rocket/wp-rocket.php' ];
			}
		);

		$context = ( new ContextBuilder() )->build( $user_id );

		$this->assertSame( [], ServiceRules::problems( $context ) );
		$this->assertSame(
			[
				'userId' => $user_id,
				'role'   => 'administrator',
			],
			$context['startedBy']
		);
		$this->assertSame( PHP_VERSION, $context['versions']['php'] );
		$this->assertSame( '3.99.1', $context['versions']['wpRocket'] );
		$this->assertNotEmpty( $context['versions']['wordpress'] );
		$this->assertContains( 'WP Rocket', array_column( $context['plugins'], 'name' ) );
		$this->assertArrayNotHasKey( 'safeMode', $context );
	}

	public function testAUserWithoutAnAccountShouldNotBeSent() {
		$context = ( new ContextBuilder() )->build( 999999 );

		$this->assertArrayNotHasKey( 'startedBy', $context );
		$this->assertSame( [], ServiceRules::problems( $context ) );
	}
}
