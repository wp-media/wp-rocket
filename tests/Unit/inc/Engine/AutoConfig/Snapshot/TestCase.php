<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Snapshot;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Admin\Options;
use WP_Rocket\Engine\Abilities\Options\AllowedOptions;
use WP_Rocket\Engine\AutoConfig\Snapshot;
use WP_Rocket\Tests\Unit\TestCase as UnitTestCase;

/**
 * Shared setup of the tests covering \WP_Rocket\Engine\AutoConfig\Snapshot, with the options kept in memory.
 *
 * A scenario 'config' can hold:
 * - 'settings': the WP Rocket settings row.
 * - 'allowlist': what AllowedOptions::get() returns.
 * - 'stored': the raw value of the snapshot option, absent for none.
 */
abstract class TestCase extends UnitTestCase {
	const OPTION = 'wp_rocket_auto_config_snapshot';

	protected $db;
	protected $autoload;
	protected $calls;
	protected $allowed;
	protected $snapshot;

	public function set_up() {
		parent::set_up();

		if ( ! defined( 'HOUR_IN_SECONDS' ) ) {
			define( 'HOUR_IN_SECONDS', 3600 );
		}

		$this->db       = [];
		$this->autoload = [];
		$this->calls    = [];

		Functions\when( 'wp_cache_delete' )->alias(
			function ( $key, $group ) {
				$this->calls[] = 'cache_delete:' . $group . ':' . $key;

				return true;
			}
		);
		Functions\when( 'get_option' )->alias(
			function ( $name, $default = false ) {
				return array_key_exists( $name, $this->db ) ? $this->db[ $name ] : $default;
			}
		);
		Functions\when( 'add_option' )->alias(
			function ( $name, $value, $deprecated = '', $autoload = null ) {
				$this->calls[] = 'add:' . $name;

				if ( array_key_exists( $name, $this->db ) ) {
					return false;
				}

				$this->db[ $name ]       = $value;
				$this->autoload[ $name ] = $autoload;

				return true;
			}
		);
		Functions\when( 'update_option' )->alias(
			function ( $name, $value, $autoload = null ) {
				$this->calls[] = 'update:' . $name;
				$this->db[ $name ] = $value;

				return true;
			}
		);
		Functions\when( 'delete_option' )->alias(
			function ( $name ) {
				$this->calls[] = 'delete:' . $name;
				unset( $this->db[ $name ] );

				return true;
			}
		);

		$this->allowed  = Mockery::mock( AllowedOptions::class );
		$this->snapshot = new Snapshot( new Options( 'wp_rocket_' ), $this->allowed );
	}

	/**
	 * Sets the stored values from a scenario 'config'.
	 *
	 * @param array $config Scenario config.
	 */
	protected function arrange( array $config ): void {
		$this->db['wp_rocket_settings'] = $config['settings'] ?? [];

		if ( array_key_exists( 'stored', $config ) ) {
			$this->db[ self::OPTION ] = $config['stored'];
		}

		$this->allowed->shouldReceive( 'get' )->andReturn( $config['allowlist'] ?? [] );
	}
}
