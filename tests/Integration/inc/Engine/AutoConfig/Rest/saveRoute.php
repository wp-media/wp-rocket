<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Integration\inc\Engine\AutoConfig\Rest;

/**
 * Test class covering the job save route of \WP_Rocket\Engine\AutoConfig\Rest::save
 *
 * A scenario 'config' holds the 'rows' of the stored final job (null for no job), the 'job_id' sent (default the
 * stored one), the 'rejected' keys and how many times Save is sent ('saves'). It can also hold the 'copy' of the
 * settings taken at Start for that job, whether the database 'fails' the settings writes, and whether the settings
 * row 'reads_empty' during Save (it keeps its stored value), and the seconds until the copy's next restore try
 * ('next_try_in'). Its 'expected' can hold the 'retry_after' the answer gives.
 *
 * @uses \WP_Rocket\Engine\AutoConfig\SaveAction
 * @uses \WP_Rocket\Engine\AutoConfig\JobStore
 *
 * @group AutoConfig
 */
class Test_SaveRoute extends TestCase {
	const OPTION   = 'wp_rocket_settings';
	const SNAPSHOT = 'wp_rocket_auto_config_snapshot';
	const REF      = '0f8fad5b-d9cb-469f-a165-70867728950e';

	private $original;

	public function set_up() {
		parent::set_up();

		$this->original = get_option( self::OPTION ); // @phpstan-ignore custom.rules.discourageOptionUsage
	}

	public function tear_down() {
		global $wpdb;

		remove_filter( 'query', [ $this, 'fail_settings_update' ] );
		$wpdb->suppress_errors( false );
		delete_option( self::SNAPSHOT ); // @phpstan-ignore custom.rules.discourageOptionUsage
		wp_clear_scheduled_hook( 'rocket_auto_config_restore' );

		if ( false === $this->original ) {
			delete_option( self::OPTION ); // @phpstan-ignore custom.rules.discourageOptionUsage
		} else {
			update_option( self::OPTION, $this->original ); // @phpstan-ignore custom.rules.discourageOptionUsage
		}

		parent::tear_down();
	}

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$settings = $config['settings'];

		update_option( self::OPTION, $settings ); // @phpstan-ignore custom.rules.discourageOptionUsage

		if ( null !== $config['rows'] ) {
			$job                  = $this->job( 'final' );
			$job['service_state'] = 'succeeded';
			$job['settings']      = $config['rows'];
			$job['ref']           = isset( $config['copy'] ) ? self::REF : '';
			$this->store_jobs( [ $job ] );
		}

		if ( isset( $config['copy'] ) ) {
			add_option(
				self::SNAPSHOT,
				[
					'ref'      => self::REF,
					'taken'    => time(),
					'values'   => $config['copy'],
					'absent'   => [],
					'attempts' => isset( $config['next_try_in'] ) ? 1 : 0,
					'next_try' => isset( $config['next_try_in'] ) ? time() + $config['next_try_in'] : 0,
				],
				'',
				false
			);
		}

		if ( ! empty( $config['fails'] ) ) {
			global $wpdb;

			$wpdb->suppress_errors( true );
			add_filter( 'query', [ $this, 'fail_settings_update' ] );
		}

		if ( ! empty( $config['reads_empty'] ) ) {
			add_filter( 'option_' . self::OPTION, '__return_empty_array' );
		}

		$response = null;

		for ( $save = 0; $save < $config['saves']; $save++ ) {
			$response = $this->dispatch( 'POST', '/jobs/' . ( $config['job_id'] ?? self::JOB_ID ) . '/save', [ 'rejected' => $config['rejected'] ] );
		}

		remove_filter( 'query', [ $this, 'fail_settings_update' ] );
		remove_filter( 'option_' . self::OPTION, '__return_empty_array' );

		$this->assertSame( $expected['status'], $response->get_status() );
		$this->assertSame( $expected['code'], $response->get_data()['code'] );

		if ( isset( $expected['message'] ) ) {
			$this->assertSame( $expected['message'], $response->get_data()['message'] );
		}

		if ( isset( $expected['retry_after'] ) ) {
			$this->assertGreaterThan( $expected['retry_after'] - 5, $response->get_data()['retry_after'] );
			$this->assertLessThanOrEqual( $expected['retry_after'], $response->get_data()['retry_after'] );
		}

		if ( isset( $expected['saved'] ) ) {
			// The job row is stored raw here: a row Save never rewrote has no saved flag.
			$this->assertSame( $expected['saved'], $this->stored_jobs()[0]['saved'] ?? false );
		}

		$after = get_option( self::OPTION ); // @phpstan-ignore custom.rules.discourageOptionUsage
		$diff  = array_keys(
			array_filter(
				$settings,
				function ( $value, $key ) use ( $after ) {
					return ( $after[ $key ] ?? null ) !== $value;
				},
				ARRAY_FILTER_USE_BOTH
			)
		);

		// Of the keys stored before Save (the sanitizer may add defaults), only the allowed ones differ.
		$this->assertEqualsCanonicalizing( $expected['changed'], $diff );
	}

	/**
	 * Breaks the write of the settings row, as a database failure would.
	 *
	 * @param string $query SQL query.
	 *
	 * @return string
	 */
	public function fail_settings_update( $query ) {
		global $wpdb;

		if ( 0 === strpos( $query, "UPDATE `{$wpdb->options}`" ) && false !== strpos( $query, "'" . self::OPTION . "'" ) ) {
			return "UPDATE `{$wpdb->prefix}rocket_no_such_table` SET a = 1";
		}

		return $query;
	}
}
