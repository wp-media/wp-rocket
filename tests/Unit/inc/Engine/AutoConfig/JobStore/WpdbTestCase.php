<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\JobStore;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Tests\Unit\TestCase as UnitTestCase;

/**
 * Shared setup of the tests covering the lock of \WP_Rocket\Engine\AutoConfig\JobStore.
 *
 * A scenario 'config' can hold:
 * - 'queries': the queries expected in order, each ['pattern' (regex, optional), 'result'].
 * - 'get_var': value read back when the insert did not take the lock, absent when it is not read.
 * - 'delete': option_value expected to be deleted on unlock, null when nothing must be deleted, absent when unlock is not covered.
 */
abstract class WpdbTestCase extends UnitTestCase {
	protected $wpdb;

	public function set_up() {
		parent::set_up();

		if ( ! defined( 'HOUR_IN_SECONDS' ) ) {
			define( 'HOUR_IN_SECONDS', 3600 );
		}

		$this->wpdb          = Mockery::mock( WpdbDouble::class );
		$this->wpdb->options = 'wp_options';
		$this->wpdb->shouldReceive( 'prepare' )->andReturnUsing(
			function ( $query, ...$args ) {
				return vsprintf( str_replace( [ '%s', '%d' ], '%s', $query ), $args );
			}
		);
		$GLOBALS['wpdb'] = $this->wpdb;

		Functions\when( 'wp_cache_delete' )->justReturn( true );
		Functions\when( 'wp_parse_url' )->alias( 'parse_url' );
	}

	public function tear_down() {
		unset( $GLOBALS['wpdb'] );

		parent::tear_down();
	}

	/**
	 * Sets what the database double must receive and return from a scenario 'config'.
	 *
	 * @param array $config Scenario config.
	 */
	protected function arrange( array $config ): void {
		foreach ( $config['queries'] ?? [] as $query ) {
			$expectation = $this->wpdb->shouldReceive( 'query' )->once();

			if ( isset( $query['pattern'] ) ) {
				$expectation->with( Mockery::pattern( $query['pattern'] ) );
			}

			$expectation->andReturn( $query['result'] );
		}

		if ( array_key_exists( 'get_var', $config ) ) {
			$this->wpdb->shouldReceive( 'get_var' )->once()->andReturn( $config['get_var'] );
		}

		if ( ! array_key_exists( 'delete', $config ) ) {
			return;
		}

		if ( null === $config['delete'] ) {
			$this->wpdb->shouldReceive( 'delete' )->never();

			return;
		}

		$this->wpdb->shouldReceive( 'delete' )->once()->with(
			'wp_options',
			[
				'option_name'  => 'rocket_auto_config_lock',
				'option_value' => $config['delete'],
			]
		);
	}
}
