<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\ServiceProvider;

use WP_Rocket\Dependencies\League\Container\Container;
use WP_Rocket\Engine\AutoConfig\Config;
use WP_Rocket\Engine\AutoConfig\Credentials;
use WP_Rocket\Engine\AutoConfig\CredentialsSubscriber;
use WP_Rocket\Engine\AutoConfig\ServiceProvider;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\ServiceProvider::register
 *
 * @group AutoConfig
 */
class Test_Register extends TestCase {
	public function testShouldRegisterTheServices() {
		$container = new Container();
		$provider  = new ServiceProvider();
		$provider->setContainer( $container );
		$provider->register();

		$this->assertInstanceOf( Config::class, $container->get( 'auto_config_config' ) );
		$this->assertInstanceOf( Credentials::class, $container->get( 'auto_config_credentials' ) );
		$this->assertInstanceOf( CredentialsSubscriber::class, $container->get( 'auto_config_credentials_subscriber' ) );
		$this->assertTrue( $provider->provides( 'auto_config_config' ) );
		$this->assertFalse( $provider->provides( 'other' ) );
	}
}
