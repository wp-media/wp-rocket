<?php

namespace WP_Rocket\Tests\Unit\inc\Addon\Cloudflare\Subscriber;

use Mockery;
use WP_Rocket\Addon\Cloudflare\Auth\AuthFactoryInterface;
use WP_Rocket\Addon\Cloudflare\Cloudflare;
use WP_Rocket\Addon\Cloudflare\Subscriber;
use WP_Rocket\Admin\{Options, Options_Data};
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering WP_Rocket\Addon\Cloudflare\Subscriber::change_auth and ::display_settings_notice
 * when the settings are saved as something other than an array.
 *
 * @group Cloudflare
 */
class TestNonArraySettings extends TestCase {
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
	 * @dataProvider nonArrayValueProvider
	 */
	public function testChangeAuthShouldReturnNonArrayValueUnchanged( $value ) {
		$this->factory->shouldReceive( 'create' )->never();
		$this->cloudflare->shouldReceive( 'change_auth' )->never();

		$this->assertSame( $value, $this->subscriber->change_auth( $value, [] ) );
	}

	/**
	 * @dataProvider nonArrayValueProvider
	 */
	public function testDisplaySettingsNoticeShouldReturnNonArrayValueUnchanged( $value ) {
		$this->cloudflare->shouldReceive( 'check_connection' )->never();

		$this->assertSame( $value, $this->subscriber->display_settings_notice( $value, [] ) );
	}

	public function nonArrayValueProvider(): array {
		return [
			'false' => [ false ],
			'null'   => [ null ],
			'string' => [ 'abc' ],
		];
	}
}
