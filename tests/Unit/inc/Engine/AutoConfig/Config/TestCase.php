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
 * WP_ROCKET_AUTOCONFIG_FORCE_ENTITLED (undefined when absent). It may also describe the site: 'multisite' and
 * 'network_active' (both false when absent), 'has_ability' (WordPress 6.9 abilities API loaded, true when absent),
 * 'app_passwords' (Application Passwords available, true when absent), 'ssl' (true when absent) and 'permalinks'
 * (the permalink structure, pretty when absent).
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

		$this->stubSite( $config );

		if ( array_key_exists( 'force_entitled', $config ) ) {
			$this->constants['WP_ROCKET_AUTOCONFIG_FORCE_ENTITLED'] = $config['force_entitled'];
		}

		$user = Mockery::mock( User::class );
		$user->shouldReceive( 'can_use_ai_configurator' )->andReturn( $config['entitled'] ?? true );

		return new Config( $user );
	}

	/**
	 * Stubs the site a scenario describes.
	 *
	 * @param array $config Scenario config.
	 */
	private function stubSite( array $config ) {
		$this->constants['WP_ROCKET_FILE'] = '/var/www/wp-content/plugins/wp-rocket/wp-rocket.php';

		Functions\when( 'is_multisite' )->justReturn( $config['multisite'] ?? false );
		Functions\when( 'plugin_basename' )->justReturn( 'wp-rocket/wp-rocket.php' );
		Functions\when( 'get_site_option' )->justReturn( ! empty( $config['network_active'] ) ? [ 'wp-rocket/wp-rocket.php' => 1 ] : [] );
		Functions\when( 'wp_is_application_passwords_available' )->justReturn( $config['app_passwords'] ?? true );
		Functions\when( 'is_ssl' )->justReturn( $config['ssl'] ?? true );
		Functions\when( 'get_option' )->justReturn( $config['permalinks'] ?? '/%postname%/' );

		if ( $config['has_ability'] ?? true ) {
			Functions\when( 'wp_register_ability' )->justReturn( null );
		}
	}
}
