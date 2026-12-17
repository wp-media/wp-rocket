<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\JobStore;

use Brain\Monkey\Functions;
use WP_Rocket\Engine\AutoConfig\JobStore;
use WP_Rocket\Tests\Unit\TestCase as UnitTestCase;

/**
 * Shared setup of the tests covering the job states of \WP_Rocket\Engine\AutoConfig\JobStore.
 *
 * A scenario 'config' can hold:
 * - 'saved': raw value of the jobs option.
 * - 'job': a running job ['started' (default 1000), 'targets', 'finished' (apply a succeeded status), 'state' (state forced in the stored record)].
 * - 'starting': a starting job ['started' (default 1000), 'targets'], saved after the running one.
 */
abstract class StateTestCase extends UnitTestCase {
	const ID_1 = 'CONFIG--01HZX0000000000000000000AA';
	const ID_2 = 'CONFIG--01HZX0000000000000000000BB';
	const URL  = 'https://service.example.com';

	protected $store;
	protected $saved;
	protected $writes;
	protected $autoload;

	public function set_up() {
		parent::set_up();

		if ( ! defined( 'HOUR_IN_SECONDS' ) ) {
			define( 'HOUR_IN_SECONDS', 3600 );
		}

		$this->saved    = [];
		$this->writes   = 0;
		$this->autoload = null;

		Functions\when( 'wp_cache_delete' )->justReturn( true );
		Functions\when( 'wp_parse_url' )->alias( 'parse_url' );
		Functions\when( 'get_option' )->alias(
			function ( $name, $default = false ) {
				return array_key_exists( $name, $this->saved ) ? $this->saved[ $name ] : $default;
			}
		);
		Functions\when( 'update_option' )->alias(
			function ( $name, $value, $autoload = null ) {
				$this->saved[ $name ] = $value;
				$this->autoload       = $autoload;
				$this->writes++;

				return true;
			}
		);

		$this->store = new JobStore();
	}

	/**
	 * Saves the jobs of a scenario 'config' and resets the write counter.
	 *
	 * @param array $config Scenario config.
	 */
	protected function arrange( array $config ): void {
		if ( array_key_exists( 'saved', $config ) ) {
			$this->saved[ JobStore::OPTION ] = $config['saved'];
		}

		if ( isset( $config['job'] ) ) {
			$this->store->save_starting( 7, self::URL, $config['job']['started'] ?? 1000, $config['job']['targets'] ?? [] );
			$this->store->set_running( self::ID_1 );

			if ( ! empty( $config['job']['finished'] ) ) {
				$this->store->apply_status( self::ID_1, $this->status( 'succeeded' ) );
			}

			if ( isset( $config['job']['state'] ) ) {
				$this->saved[ JobStore::OPTION ][0]['state'] = $config['job']['state'];
			}
		}

		if ( isset( $config['starting'] ) ) {
			$this->store->save_starting( 7, self::URL, $config['starting']['started'] ?? 1000, $config['starting']['targets'] ?? [] );
		}

		$this->writes = 0;
	}

	/**
	 * Builds a status as the client parses it.
	 *
	 * @param string $state State of the job.
	 * @param array  $more  Fields replacing the defaults.
	 *
	 * @return array
	 */
	protected function status( string $state, array $more = [] ): array {
		return array_merge(
			[
				'state'            => $state,
				'step'             => 'check',
				'error'            => '',
				'cancel_requested' => false,
				'summary'          => null,
			],
			$more
		);
	}

	/**
	 * Asserts fields of a stored job, a dotted key reaching a nested field.
	 *
	 * @param string $job_id   Job id.
	 * @param array  $expected Field => value.
	 */
	protected function assertJob( string $job_id, array $expected ): void {
		foreach ( $expected as $path => $value ) {
			$actual = $this->store->get( $job_id );

			foreach ( explode( '.', (string) $path ) as $segment ) {
				$actual = $actual[ $segment ];
			}

			$this->assertSame( $value, $actual, (string) $path );
		}
	}
}
