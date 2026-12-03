<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\JobPresenter;

use Brain\Monkey\Functions;
use WP_Rocket\Engine\AutoConfig\JobPresenter;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\JobPresenter
 *
 * @group AutoConfig
 */
class TestPresent extends TestCase {
	const JOB_ID = 'CONFIG--01HZX0000000000000000000AA';

	public function set_up() {
		parent::set_up();

		Functions\when( '__' )->returnArg();
		Functions\when( 'admin_url' )->alias(
			function ( $path ) {
				return 'https://site.example.com/wp-admin/' . $path;
			}
		);
		Functions\when( 'wp_create_nonce' )->justReturn( 'abc123' );
		Functions\when( 'esc_url_raw' )->returnArg();
		Functions\when( 'add_query_arg' )->alias(
			function ( $args, $url ) {
				return $url . '?' . http_build_query( $args );
			}
		);
		Functions\when( 'wp_date' )->alias(
			function ( $format, $timestamp ) {
				return gmdate( $format, $timestamp );
			}
		);
	}

	public function testLogUrlShouldPointToTheLogActionWithTheJobAndANonce() {
		$this->assertSame(
			'https://site.example.com/wp-admin/admin-ajax.php?action=rocket_auto_config_log&job=' . self::JOB_ID . '&_ajax_nonce=abc123',
			JobPresenter::log_url( self::JOB_ID )
		);
	}

	public function invalidIdProvider() {
		return [
			'no service job id' => [ '' ],
			'bad format'        => [ 'job-1' ],
			'lowercase'         => [ 'config--01hzx0000000000000000000aa' ],
		];
	}

	/**
	 * @dataProvider invalidIdProvider
	 */
	public function testLogUrlShouldBeEmptyWithoutAValidServiceJobId( $id ) {
		$this->assertSame( '', JobPresenter::log_url( $id ) );
	}

	public function testShouldAddTheDisplayFields() {
		$job = JobPresenter::present(
			[
				'id'      => self::JOB_ID,
				'started' => 86400,
				'state'   => 'final',
				'step'    => 'done',
				'summary' => [
					'outcome'          => 'improved',
					'restore_verified' => true,
					'enabled'          => 3,
					'disabled'         => 1,
					'failure_reason'   => '',
				],
			]
		);

		$this->assertSame( '1970-01-02 00:00', $job['started_label'] );
		$this->assertSame( 'Finished', $job['state_label'] );
		$this->assertSame( 'Outcome: improved. Site restored: Yes. Enabled: 3, disabled: 1.', $job['summary_text'] );
		$this->assertStringContainsString( 'job=' . self::JOB_ID, $job['log_url'] );
	}

	public function testShouldShowTheFailureReasonAndThatTheSiteWasNotRestored() {
		$text = JobPresenter::summary_text(
			[
				'outcome'          => 'failed',
				'restore_verified' => false,
				'enabled'          => 0,
				'disabled'         => 0,
				'failure_reason'   => 'timeout',
			]
		);

		$this->assertStringContainsString( 'Site restored: No', $text );
		$this->assertStringContainsString( 'Reason: timeout', $text );
	}

	public function testAJobWithoutResultOrServiceIdShouldHaveNoSummaryNorLog() {
		$job = JobPresenter::present( [ 'id' => '', 'started' => 0, 'state' => 'starting', 'summary' => null ] );

		$this->assertSame( '', $job['summary_text'] );
		$this->assertSame( '', $job['log_url'] );
		$this->assertSame( '', $job['started_label'] );
		$this->assertSame( 'Starting', $job['state_label'] );
	}
}
