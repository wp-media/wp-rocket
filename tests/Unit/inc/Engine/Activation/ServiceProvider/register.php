<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\Activation\ServiceProvider;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Admin\Options;
use WP_Rocket\Dependencies\League\Container\Container;
use WP_Rocket\Engine\Activation\ServiceProvider;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\Activation\ServiceProvider::register
 *
 * The activation container holds no AutoConfig service: a service listed in 'expected' must be provided and built
 * with only what the container is given here ('options_api' and 'template_path').
 *
 * @group AutoConfig
 * @group Activation
 */
class Test_Register extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		Functions\when( 'rocket_direct_filesystem' )->justReturn( Mockery::mock( 'WP_Filesystem_Direct' ) );

		$container = new Container();
		$container->add( 'options_api', Mockery::mock( Options::class ) );
		$container->add( 'template_path', '/templates' );

		$provider = new ServiceProvider();
		$provider->setContainer( $container );
		$provider->register();

		$this->assertTrue( $provider->provides( $config['service'] ) );
		$this->assertInstanceOf( $expected['class'], $container->get( $config['service'] ) );
	}
}
