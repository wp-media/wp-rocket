<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\ContextBuilder;

use Brain\Monkey\Functions;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\ContextBuilder::build
 *
 * A scenario 'config' holds the 'user_id' and the raw 'sources' of the site (roles, versions, theme, plugins, hosting).
 * Whatever the scenario, the context built must have no problem for the rules of the service (ServiceRules), and its
 * size must fit. Its 'expected' holds the exact 'context', or the 'plugin_names' kept, or the 'plugin_count'.
 *
 * @covers \WP_Rocket\Engine\AutoConfig\ContextBuilder
 *
 * @group AutoConfig
 */
class Build extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$context = $this->builder_with( $config['sources'] )->build( $config['user_id'] ?? 7 );

		$this->assertSame( [], ServiceRules::problems( $context ) );
		$this->assertLessThanOrEqual( ServiceRules::MAX_BYTES, strlen( (string) json_encode( $context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ) );
		$this->assertArrayNotHasKey( 'safeMode', $context );

		if ( array_key_exists( 'context', $expected ) ) {
			$this->assertSame( $expected['context'], $context );
		}

		if ( isset( $expected['plugin_count'] ) ) {
			$this->assertCount( $expected['plugin_count'], $context['plugins'] ?? [] );
		}

		if ( isset( $expected['plugin_names'] ) ) {
			$this->assertSame( $expected['plugin_names'], array_column( $context['plugins'] ?? [], 'name' ) );
		}

		if ( isset( $expected['plugin_count_below'] ) ) {
			$this->assertLessThan( $expected['plugin_count_below'], count( $context['plugins'] ?? [] ) );
			$this->assertGreaterThan( 0, count( $context['plugins'] ?? [] ) );
		}

		if ( isset( $expected['keeps_the_first_plugins'] ) ) {
			$this->assertSame(
				array_map( 'trim', array_column( array_slice( $config['sources']['plugins'], 0, count( $context['plugins'] ) ), 'name' ) ),
				array_column( $context['plugins'], 'name' )
			);
		}
	}

	public function testTheDefaultSourcesShouldReadTheSiteWithoutMarkupOrTranslation() {
		$theme = \Mockery::mock( 'WP_Theme' );
		$theme->shouldReceive( 'get' )->with( 'Name' )->andReturn( 'Twenty: Twenty' );
		$theme->shouldReceive( 'get' )->with( 'Version' )->andReturn( '2.5' );

		$user = (object) [ 'roles' => [ 'editor' ] ];

		Functions\when( 'get_userdata' )->justReturn( $user );
		Functions\when( 'get_bloginfo' )->justReturn( '6.8.1' );
		Functions\when( 'wp_get_theme' )->justReturn( $theme );
		Functions\when( 'rocket_get_constant' )->justReturn( '3.25-alpha2' );
		Functions\when( 'is_multisite' )->justReturn( false );
		Functions\when( 'wp_get_active_and_valid_plugins' )->justReturn( [ '/plugins/a/a.php', '/plugins/b/b.php' ] );

		$read = [];

		Functions\when( 'get_plugin_data' )->alias(
			function ( $file, $markup, $translate ) use ( &$read ) {
				$read[] = [ $file, $markup, $translate ];

				return 'a/a.php' === substr( $file, -7 ) ? [
					'Name'    => 'Plugin <b>A</b>',
					'Version' => '1.0',
				] : [
					'Name'    => '',
					'Version' => '2.0',
				];
			}
		);

		$builder = \Mockery::mock( \WP_Rocket\Engine\AutoConfig\ContextBuilder::class )->makePartial()->shouldAllowMockingProtectedMethods();
		$builder->shouldReceive( 'get_hosting' )->andReturn( 'wpengine' );

		$context = $builder->build( 5 );

		$this->assertSame( [], ServiceRules::problems( $context ) );
		$this->assertSame(
			[
				'startedBy' => [
					'userId' => 5,
					'role'   => 'editor',
				],
				'versions'  => [
					'wordpress' => '6.8.1',
					'php'       => PHP_VERSION,
					'wpRocket'  => '3.25-alpha2',
					'theme'     => [
						'name'    => 'Twenty Twenty',
						'version' => '2.5',
					],
				],
				'plugins'   => [
					[
						'name'    => 'Plugin b A /b',
						'version' => '1.0',
					],
				],
				'hosting'   => 'wpengine',
			],
			$context
		);
		$this->assertSame( [ [ '/plugins/a/a.php', false, false ], [ '/plugins/b/b.php', false, false ] ], $read );
	}

	public function testTheContextShouldHoldNothingThatIdentifiesAUserOrTheSite() {
		$context = $this->builder_with(
			[
				'roles'    => [ 'administrator' ],
				'versions' => [ 'wordpress' => '6.8' ],
				'plugins'  => [
					[
						'name'    => 'Foo',
						'version' => '1',
					],
				],
			]
		)->build( 9 );

		$this->assertSame( [ 'startedBy', 'versions', 'plugins' ], array_keys( $context ) );
		$this->assertSame( [ 'userId', 'role' ], array_keys( $context['startedBy'] ) );
	}

	private function plugin_names_with( bool $multisite, array $network_files ): array {
		Functions\when( 'is_multisite' )->justReturn( $multisite );
		Functions\when( 'wp_get_active_and_valid_plugins' )->justReturn( [ '/plugins/b/b.php', '/plugins/c/c.php' ] );
		Functions\when( 'get_plugin_data' )->alias(
			function ( $file ) {
				return [
					'Name'    => 'Plugin ' . basename( $file, '.php' ),
					'Version' => '1.0',
				];
			}
		);

		if ( $multisite ) {
			Functions\when( 'wp_get_active_network_plugins' )->justReturn( $network_files );
		} else {
			Functions\expect( 'wp_get_active_network_plugins' )->never();
		}

		$builder = \Mockery::mock( \WP_Rocket\Engine\AutoConfig\ContextBuilder::class )->makePartial()->shouldAllowMockingProtectedMethods();

		$method = new \ReflectionMethod( $builder, 'get_raw_plugins' );
		$method->setAccessible( true );

		return array_column( $method->invoke( $builder ), 'name' );
	}

	public function testOnAMultisiteTheNetworkPluginsShouldBeListedFirstWithoutDuplicates() {
		$this->assertSame(
			[ 'Plugin a', 'Plugin b', 'Plugin c' ],
			$this->plugin_names_with( true, [ '/plugins/a/a.php', '/plugins/b/b.php' ] )
		);
	}

	public function testWithoutMultisiteTheNetworkPluginsShouldNotBeAsked() {
		$this->assertSame( [ 'Plugin b', 'Plugin c' ], $this->plugin_names_with( false, [] ) );
	}
}
