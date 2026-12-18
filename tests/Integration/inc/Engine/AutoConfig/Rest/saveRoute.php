<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Integration\inc\Engine\AutoConfig\Rest;

/**
 * Test class covering the job save route of \WP_Rocket\Engine\AutoConfig\Rest::save
 *
 * A scenario 'config' holds the 'rows' of the stored final job (null for no job), the 'job_id' sent (default the
 * stored one), the 'rejected' keys and how many times Save is sent ('saves').
 *
 * @uses \WP_Rocket\Engine\AutoConfig\SaveAction
 * @uses \WP_Rocket\Engine\AutoConfig\JobStore
 *
 * @group AutoConfig
 */
class Test_SaveRoute extends TestCase {
	const OPTION = 'wp_rocket_settings';

	private $original;

	public function set_up() {
		parent::set_up();

		$this->original = get_option( self::OPTION ); // @phpstan-ignore custom.rules.discourageOptionUsage
	}

	public function tear_down() {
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
			$this->store_jobs( [ $job ] );
		}

		$response = null;

		for ( $save = 0; $save < $config['saves']; $save++ ) {
			$response = $this->dispatch( 'POST', '/jobs/' . ( $config['job_id'] ?? self::JOB_ID ) . '/save', [ 'rejected' => $config['rejected'] ] );
		}

		$this->assertSame( $expected['status'], $response->get_status() );
		$this->assertSame( $expected['code'], $response->get_data()['code'] );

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
}
