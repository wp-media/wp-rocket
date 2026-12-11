<?php

namespace WP_Rocket\Tests\Unit\inc\Addon\Cloudflare\Subscriber;

use Mockery;
use WP_Rocket\Addon\Cloudflare\Auth\AuthFactoryInterface;
use WP_Rocket\Addon\Cloudflare\Cloudflare;
use WP_Rocket\Addon\Cloudflare\Subscriber;
use WP_Rocket\Admin\{Options, Options_Data};
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering WP_Rocket\Addon\Cloudflare\Subscriber::change_auth
 *
 * @group Cloudflare
 */
class TestChangeAuth extends TestCase {
	private $factory;
	private $cloudflare;
	private $subscriber;

	protected function setUp(): void {
		parent::setUp();

		$this->cloudflare = Mockery::mock( Cloudflare::class );
		$this->factory    = Mockery::mock( AuthFactoryInterface::class );
		$this->subscriber = new Subscriber( $this->cloudflare, Mockery::mock( Options_Data::class ), Mockery::mock( Options::class ), $this->factory );
	}

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnNonArrayValueUnchanged( $config, $expected ) {
		$this->factory->shouldReceive( 'create' )->never();
		$this->cloudflare->shouldReceive( 'change_auth' )->never();

		$this->assertSame( $expected, $this->subscriber->change_auth( $config['value'], [] ) );
	}
}
