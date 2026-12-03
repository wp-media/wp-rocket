<?php

namespace WP_Rocket\Tests\Integration\inc\Engine\AutoConfig\Subscriber;

use WP_Rocket\Engine\AutoConfig\JobStore;
use WP_Rocket\Tests\Integration\AjaxTestCase;
use WP_Rocket\Tests\Integration\IsolateHookTrait;

/**
 * @covers \WP_Rocket\Engine\AutoConfig\Subscriber
 * @uses   \WP_Rocket\Engine\AutoConfig\Actions
 * @uses   \WP_Rocket\Engine\AutoConfig\Credentials
 * @uses   \WP_Rocket\Engine\AutoConfig\JobStore
 *
 * @group  AdminOnly
 * @group  AutoConfig
 */
class AjaxTest extends AjaxTestCase {
	use IsolateHookTrait;

	const JOB_ID = 'CONFIG--01HZX0000000000000000000AA';

	public function set_up() {
		parent::set_up();

		$this->clear_jobs();

		// Other plugin code on admin_init (the upgrader, license checks) makes requests and needs tables this test does not set up.
		$this->unregisterAllCallbacks( 'admin_init' );
	}

	public function tear_down() {
		$this->restoreWpHook( 'admin_init' );

		$this->clear_jobs();
		delete_user_meta( get_current_user_id(), 'rocket_auto_config_consent' );

		parent::tear_down();
	}

	public function actionProvider() {
		return [
			'consent' => [ 'rocket_auto_config_consent' ],
			'start'   => [ 'rocket_auto_config_start' ],
			'status'  => [ 'rocket_auto_config_status' ],
			'cancel'  => [ 'rocket_auto_config_cancel' ],
		];
	}

	public function testCallbacksAreRegistered() {
		foreach ( [ 'consent', 'start', 'status', 'cancel' ] as $name ) {
			$this->assertTrue( (bool) has_action( 'wp_ajax_rocket_auto_config_' . $name ), $name );
		}

		$this->assertTrue( (bool) has_action( 'load-settings_page_wprocket' ) );
	}

	/**
	 * Runs an action and returns the decoded answer, whatever way the request ended.
	 */
	private function run_action( string $action ) {
		$this->action = $action;

		// The test case appends every answer to the last one: start each call clean.
		$this->_last_response = '';

		try {
			$this->_handleAjax( $action );
		} catch ( \WPAjaxDieContinueException | \WPAjaxDieStopException $exception ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch -- The answer was sent.
		}

		return json_decode( $this->_last_response );
	}

	/**
	 * @dataProvider actionProvider
	 */
	public function testShouldRefuseAUserWithoutTheCapabilityAndChangeNothing( $action ) {
		$this->_setRole( 'editor' );
		$_POST['_ajax_nonce'] = wp_create_nonce( 'rocket-ajax' );
		$_POST['consent']     = '1';
		$_POST['job_id']      = self::JOB_ID;

		$response = $this->run_action( $action );

		$this->assertFalse( $response->success );
		$this->assertSame( 'forbidden', $response->data->code );
		$this->assertFalse( $this->stored_jobs() );
		$this->assertEmpty( get_user_meta( get_current_user_id(), 'rocket_auto_config_consent', true ) );
	}

	/**
	 * @dataProvider actionProvider
	 */
	public function testShouldRefuseAnInvalidNonceAndChangeNothing( $action ) {
		self::setAdminCap();
		$this->_setRole( 'administrator' );
		$_POST['_ajax_nonce'] = 'invalid';
		$_POST['consent']     = '1';

		$this->action = $action;

		try {
			$this->_handleAjax( $action );
			$this->fail( 'The request should have ended.' );
		} catch ( \WPAjaxDieStopException | \WPAjaxDieContinueException $exception ) {
			// The test case ends the request with one or the other (Stop when nothing was output yet, Continue after): the message is what a browser receives.
			$this->assertSame( '-1', $exception->getMessage() );
		}

		$this->assertFalse( $this->stored_jobs() );
		$this->assertEmpty( get_user_meta( get_current_user_id(), 'rocket_auto_config_consent', true ) );
	}

	public function testStartShouldBeRefusedWithTheReasonAndSaveNothingWhenTheFeatureIsUnavailable() {
		self::setAdminCap();
		$this->_setRole( 'administrator' );
		$_POST['_ajax_nonce'] = wp_create_nonce( 'rocket-ajax' );

		$response = $this->run_action( 'rocket_auto_config_start' );

		$this->assertFalse( $response->success );
		$this->assertSame( 'unavailable', $response->data->code );
		$this->assertNotSame( '', $response->data->message );
		$this->assertFalse( $this->stored_jobs() );
		$this->assertNull( $this->lock_row() );
	}

	public function testConsentShouldBeSavedAndWithdrawn() {
		self::setAdminCap();
		$this->_setRole( 'administrator' );
		$_POST['_ajax_nonce'] = wp_create_nonce( 'rocket-ajax' );
		$_POST['consent']     = '1';

		$this->assertTrue( $this->run_action( 'rocket_auto_config_consent' )->success );
		$this->assertSame( '1', get_user_meta( get_current_user_id(), 'rocket_auto_config_consent', true ) );

		$_POST['consent'] = '0';

		$this->assertTrue( $this->run_action( 'rocket_auto_config_consent' )->success );
		$this->assertFalse( metadata_exists( 'user', get_current_user_id(), 'rocket_auto_config_consent' ) );
	}

	public function testTwoRequestsShouldNotHoldTheLockAtTheSameTime() {
		$store = new JobStore();
		$other = new JobStore();

		$this->assertTrue( $store->lock() );
		$this->assertFalse( $other->lock() );

		$other->unlock();
		$this->assertNotNull( $this->lock_row(), 'A request without the lock must not release it.' );

		$store->unlock();
		$this->assertNull( $this->lock_row() );
		$this->assertTrue( $other->lock() );
		$other->unlock();
	}

	public function testOpeningTheSettingsPageWithoutAnActiveJobShouldTakeNoLockAndWriteNothing() {
		self::setAdminCap();
		$this->_setRole( 'administrator' );

		do_action( 'load-settings_page_wprocket' );

		$this->assertFalse( $this->stored_jobs() );
		$this->assertNull( $this->lock_row() );
	}

	public function testOpeningTheSettingsPageShouldAbandonAJobOlderThanAnHour() {
		self::setAdminCap();
		$this->_setRole( 'administrator' );
		$this->store_jobs(
			[
				[
					'id'          => self::JOB_ID,
					'user_id'     => 1,
					'service_url' => 'https://service.example.com',
					'started'     => time() - 2 * HOUR_IN_SECONDS,
					'state'       => JobStore::RUNNING,
					'step'        => '',
					'error'       => '',
					'summary'     => null,
				],
			]
		);

		do_action( 'load-settings_page_wprocket' );

		$jobs = $this->stored_jobs();

		$this->assertSame( JobStore::ABANDONED, $jobs[0]['state'] );
		$this->assertNull( $this->lock_row(), 'The lock is released.' );
	}

	public function testOpeningTheSettingsPageShouldLeaveAYoungJobAlone() {
		self::setAdminCap();
		$this->_setRole( 'administrator' );
		$job = [
			'id'          => self::JOB_ID,
			'user_id'     => 1,
			'service_url' => 'https://service.example.com',
			'started'     => time() - 600,
			'state'       => JobStore::RUNNING,
			'step'        => '',
			'error'       => '',
			'summary'     => null,
		];
		$this->store_jobs( [ $job ] );

		do_action( 'load-settings_page_wprocket' );

		$this->assertSame( [ $job ], $this->stored_jobs() );
		$this->assertNull( $this->lock_row() );
	}

	// The plugin option functions are discouraged in plugin code; here they read and write what the code under test saved. One targeted ignore each.

	private function stored_jobs() {
		return get_option( JobStore::OPTION ); // @phpstan-ignore custom.rules.discourageOptionUsage
	}

	private function store_jobs( array $jobs ) {
		update_option( JobStore::OPTION, $jobs, false ); // @phpstan-ignore custom.rules.discourageOptionUsage
	}

	private function clear_jobs() {
		delete_option( JobStore::OPTION ); // @phpstan-ignore custom.rules.discourageOptionUsage
		delete_option( JobStore::LOCK ); // @phpstan-ignore custom.rules.discourageOptionUsage
	}

	private function lock_row() {
		global $wpdb;

		return $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", JobStore::LOCK ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
}
