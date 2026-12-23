<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Config;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Engine\AutoConfig\Config;
use WP_Rocket\Engine\License\API\User;
use WP_Rocket\Tests\Unit\TestCase as UnitTestCase;

/**
 * Shared setup of the tests covering \WP_Rocket\Engine\AutoConfig\Config.
 *
 * A scenario 'config' holds 'url', the value of WP_ROCKET_AUTOCONFIG_URL: the constant stays undefined when it is null or absent,
 * 'entitled', what User::can_use_ai_configurator() answers (true when absent), and 'force_entitled', the value of
 * WP_ROCKET_AUTOCONFIG_FORCE_ENTITLED (undefined when absent).
 */
abstract class TestCase extends UnitTestCase {
	public function set_up() {
		parent::set_up();

		Functions\when( '__' )->returnArg();
		Functions\when( 'wp_parse_url' )->alias( 'parse_url' );
	}

	/**
	 * Defines the address constant from a scenario 'config' and builds the Config.
	 *
	 * @param array $config Scenario config.
	 *
	 * @return Config
	 */
	protected function makeConfig( array $config ): Config {
		if ( isset( $config['url'] ) ) {
			$this->constants['WP_ROCKET_AUTOCONFIG_URL'] = $config['url'];
		}

		if ( array_key_exists( 'force_entitled', $config ) ) {
			$this->constants['WP_ROCKET_AUTOCONFIG_FORCE_ENTITLED'] = $config['force_entitled'];
		}

		$user = Mockery::mock( User::class );
		$user->shouldReceive( 'can_use_ai_configurator' )->andReturn( $config['entitled'] ?? true );

		return new Config( $user );
	}
}
