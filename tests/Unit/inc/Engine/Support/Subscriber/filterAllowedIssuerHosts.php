<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\Support\Subscriber;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Admin\Options_Data;
use WP_Rocket\Engine\License\API\User;
use WP_Rocket\Engine\Support\Meta;
use WP_Rocket\Engine\Support\Rest;
use WP_Rocket\Engine\Support\Subscriber;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\Support\Subscriber::filter_allowed_issuer_hosts
 *
 * @group Support
 */
class TestFilterAllowedIssuerHosts extends TestCase {
	/**
	 * Subscriber instance.
	 *
	 * @var Subscriber
	 */
	private $subscriber;

	/**
	 * Stubs wp_parse_url() and creates the subscriber.
	 *
	 * @return void
	 */
	public function set_up() {
		parent::set_up();

		Functions\when( 'wp_parse_url' )->alias( 'parse_url' );

		$this->subscriber = new Subscriber(
			Mockery::mock( Rest::class ),
			Mockery::mock( Meta::class ),
			Mockery::mock( Options_Data::class ),
			Mockery::mock( User::class )
		);
	}

	/**
	 * Checks the hosts the chat library is allowed to send the licence key to.
	 *
	 * @dataProvider configTestData
	 *
	 * @param array $config   Incoming hosts, product and issuer constant value.
	 * @param array $expected Expected hosts.
	 *
	 * @return void
	 */
	public function testShouldReturnExpectedHosts( $config, $expected ) {
		$this->constants['WP_ROCKET_WAP_ISSUER_URL'] = $config['constant'];

		$this->assertSame( $expected['hosts'], $this->subscriber->filter_allowed_issuer_hosts( $config['hosts'], $config['product'] ) );
	}
}
