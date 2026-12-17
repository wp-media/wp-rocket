<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Config;

use Brain\Monkey\Functions;
use WP_Rocket\Engine\AutoConfig\Config;
use WP_Rocket\Tests\Unit\TestCase as UnitTestCase;

/**
 * Shared setup of the tests covering \WP_Rocket\Engine\AutoConfig\Config.
 *
 * A scenario 'config' holds 'url', the value of WP_ROCKET_AUTOCONFIG_URL: the constant stays undefined when it is null or absent.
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

		return new Config();
	}
}
