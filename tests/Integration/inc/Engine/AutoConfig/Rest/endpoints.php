<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Integration\inc\Engine\AutoConfig\Rest;

use WP_REST_Request;
use WP_Rocket\Engine\AutoConfig\JobStore;
use WP_Rocket\Tests\Integration\CapTrait;
use WPMedia\PHPUnit\Integration\RESTfulTestCase;

/**
 * Test class covering the routes of \WP_Rocket\Engine\AutoConfig\Rest
 *
 * @uses \WP_Rocket\Engine\AutoConfig\Actions
 * @uses \WP_Rocket\Engine\AutoConfig\Credentials
 * @uses \WP_Rocket\Engine\AutoConfig\JobStore
 *
 * @group AutoConfig
 */
class Test_Endpoints extends RESTfulTestCase {
	use CapTrait;

	const BASE   = '/wp-rocket/v1/auto-config';
	const JOB_ID = 'CONFIG--01HZX0000000000000000000AA';

	public static function set_up_before_class() {
		parent::set_up_before_class();

		self::hasAdminCapBeforeClass();
	}

	public static function tear_down_after_class() {
		self::resetAdminCap();

		parent::tear_down_after_class();
	}

	public function set_up() {
		parent::set_up();

		self::setAdminCap();
		$this->clear_jobs();
		wp_set_current_user( $this->factory()->user->create( [ 'role' => 'administrator' ] ) );
	}

	public function tear_down() {
		$this->clear_jobs();
		delete_user_meta( get_current_user_id(), 'rocket_auto_config_consent' );
		wp_set_current_user( 0 );

		parent::tear_down();
	}

	public function routeProvider() {
		return [
			'consent'       => [ 'POST', '/consent', [ 'consent' => '1' ] ],
			'start'         => [ 'POST', '/jobs', [] ],
			'status'        => [ 'GET', '/jobs', [] ],
			'status of one' => [ 'GET', '/jobs/' . self::JOB_ID, [] ],
			'cancel'        => [ 'POST', '/jobs/cancel', [] ],
			'cancel one'    => [ 'POST', '/jobs/' . self::JOB_ID . '/cancel', [] ],
			'log'           => [ 'GET', '/jobs/' . self::JOB_ID . '/log', [] ],
		];
	}

	/**
	 * @dataProvider routeProvider
	 */
	public function testShouldRefuseALoggedOutVisitorWith401AndChangeNothing( $method, $path, $params ) {
		wp_set_current_user( 0 );

		$response = $this->dispatch( $method, $path, $params );

		$this->assertSame( 401, $response->get_status() );
		$this->assertSame( 'rest_forbidden', $response->get_data()['code'] );
		$this->assertFalse( $this->stored_jobs() );
	}

	/**
	 * @dataProvider routeProvider
	 */
	public function testShouldRefuseAUserWithoutTheCapabilityWith403AndChangeNothing( $method, $path, $params ) {
		wp_set_current_user( $this->factory()->user->create( [ 'role' => 'editor' ] ) );

		$response = $this->dispatch( $method, $path, $params );

		$this->assertSame( 403, $response->get_status() );
		$this->assertSame( 'rest_forbidden', $response->get_data()['code'] );
		$this->assertFalse( $this->stored_jobs() );
		$this->assertEmpty( get_user_meta( get_current_user_id(), 'rocket_auto_config_consent', true ) );
	}

	public function testConsentShouldBeSavedAndWithdrawn() {
		$response = $this->dispatch( 'POST', '/consent', [ 'consent' => '1' ] );

		$this->assertSame( 200, $response->get_status() );
		$this->assertTrue( $response->get_data()['success'] );
		$this->assertSame( '1', get_user_meta( get_current_user_id(), 'rocket_auto_config_consent', true ) );

		$response = $this->dispatch( 'POST', '/consent', [ 'consent' => '0' ] );

		$this->assertSame( 200, $response->get_status() );
		$this->assertTrue( $response->get_data()['success'] );
		$this->assertFalse( metadata_exists( 'user', get_current_user_id(), 'rocket_auto_config_consent' ) );
	}

	public function testConsentShouldBeRequired() {
		$response = $this->dispatch( 'POST', '/consent', [] );

		$this->assertSame( 400, $response->get_status() );
		$this->assertSame( 'rest_missing_callback_param', $response->get_data()['code'] );
	}

	public function testStartShouldRefuseAFieldThatIsNotATextWith400() {
		$response = $this->dispatch( 'POST', '/jobs', [ 'options' => [ 'a' ] ] );

		$this->assertSame( 400, $response->get_status() );
		$this->assertSame( 'rest_invalid_param', $response->get_data()['code'] );
		$this->assertFalse( $this->stored_jobs() );
	}

	public function testStartShouldAnswerWithTheReasonAndSaveNothingWhenTheFeatureIsUnavailable() {
		$response = $this->dispatch( 'POST', '/jobs', [] );
		$data     = $response->get_data();

		$this->assertSame( 503, $response->get_status() );
		$this->assertFalse( $data['success'] );
		$this->assertSame( 'unavailable', $data['code'] );
		$this->assertNotSame( '', $data['message'] );
		$this->assertFalse( $this->stored_jobs() );
		$this->assertNull( $this->lock_row() );
	}

	public function testStatusShouldAnswer404WhenThereIsNoJob() {
		foreach ( [ '/jobs', '/jobs/' . self::JOB_ID, '/jobs/not-a-job' ] as $path ) {
			$response = $this->dispatch( 'GET', $path );

			$this->assertSame( 404, $response->get_status(), $path );
			$this->assertSame( 'no_job', $response->get_data()['code'], $path );
		}
	}

	public function testCancelShouldAnswer404WhenThereIsNoJob() {
		foreach ( [ '/jobs/cancel', '/jobs/' . self::JOB_ID . '/cancel' ] as $path ) {
			$response = $this->dispatch( 'POST', $path );

			$this->assertSame( 404, $response->get_status(), $path );
			$this->assertSame( 'no_job', $response->get_data()['code'], $path );
		}
	}

	public function testCancelShouldAnswer409ForAJobThatIsNotRunning() {
		$this->store_jobs( [ $this->job( JobStore::FINAL ) ] );

		$response = $this->dispatch( 'POST', '/jobs/' . self::JOB_ID . '/cancel' );

		$this->assertSame( 409, $response->get_status() );
		$this->assertSame( 'not_running', $response->get_data()['code'] );
		$this->assertSame( self::JOB_ID, $response->get_data()['job']['id'] );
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

	private function dispatch( string $method, string $path, array $params = [] ) {
		$request = new WP_REST_Request( $method, self::BASE . $path );
		$request->set_header( 'Content-Type', 'application/x-www-form-urlencoded' );

		if ( 'GET' === $method ) {
			$request->set_query_params( $params );
		} else {
			$request->set_body_params( $params );
		}

		return rest_do_request( $request );
	}

	private function job( string $state ): array {
		return [
			'id'          => self::JOB_ID,
			'user_id'     => 1,
			'service_url' => 'https://service.example.com',
			'started'     => time(),
			'state'       => $state,
			'step'        => '',
			'error'       => '',
			'summary'     => null,
		];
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
