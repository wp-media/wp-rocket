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

		if ( file_exists( $this->plugin_file() ) ) {
			unlink( $this->plugin_file() );
		}

		wp_set_current_user( 0 );

		parent::tear_down();
	}

	/**
	 * Path of the plugin file the tests write, so that the active plugins do not depend on the site.
	 */
	private function plugin_file(): string {
		return WP_PLUGIN_DIR . '/wpr-context-test-plugin.php';
	}

	private function activate_only( array $files ): void {
		add_filter(
			'option_active_plugins',
			function () use ( $files ) {
				return $files;
			}
		);
	}

	public function testShouldBuildAContextTheServiceAccepts() {
		$user_id = $this->factory()->user->create( [ 'role' => 'administrator' ] );

		file_put_contents( $this->plugin_file(), "<?php\n/**\n * Plugin Name: Context Test Plugin\n * Version: 1.2.3\n */\n" );
		$this->activate_only( [ 'wpr-context-test-plugin.php' ] );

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
		$this->assertSame(
			[
				[
					'name'    => 'Context Test Plugin',
					'version' => '1.2.3',
				],
			],
			$context['plugins']
		);
		$this->assertArrayNotHasKey( 'safeMode', $context );
	}

	public function testASiteWithoutActivePluginsShouldSendNoPluginsKey() {
		$this->activate_only( [] );

		$context = ( new ContextBuilder() )->build( $this->factory()->user->create( [ 'role' => 'administrator' ] ) );

		$this->assertArrayNotHasKey( 'plugins', $context );
		$this->assertSame( [], ServiceRules::problems( $context ) );
	}

	public function testAUserWithSeveralRolesShouldBeSentWithTheFirstRole() {
		$user_id = $this->factory()->user->create( [ 'role' => 'editor' ] );
		get_userdata( $user_id )->add_role( 'author' );

		$context = ( new ContextBuilder() )->build( $user_id );

		$this->assertSame( [ 'userId' => $user_id, 'role' => 'editor' ], $context['startedBy'] );
		$this->assertSame( [], ServiceRules::problems( $context ) );
	}

	public function testAUserWithoutARoleShouldStillBeSentWithItsId() {
		$user_id = $this->factory()->user->create( [ 'role' => 'editor' ] );
		get_userdata( $user_id )->set_role( '' );

		$context = ( new ContextBuilder() )->build( $user_id );

		$this->assertSame( [ 'userId' => $user_id, 'role' => 'no role' ], $context['startedBy'] );
		$this->assertSame( [], ServiceRules::problems( $context ) );
	}
}
