<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Actions;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Engine\AutoConfig\Actions;
use WP_Rocket\Engine\AutoConfig\Client;
use WP_Rocket\Engine\AutoConfig\ClientResult;
use WP_Rocket\Engine\AutoConfig\Config;
use WP_Rocket\Engine\AutoConfig\Credentials;
use WP_Rocket\Engine\AutoConfig\InputParser;
use WP_Rocket\Engine\AutoConfig\JobStore;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Actions
 *
 * @group AutoConfig
 */
class TestActions extends TestCase {
	const JOB_ID  = 'CONFIG--01HZX0000000000000000000AA';
	const OTHER   = 'CONFIG--01HZX0000000000000000000BB';
	const SERVICE = 'https://service.example.com';

	private $service_config;
	private $credentials;
	private $client;
	private $store;
	private $actions;

	public function set_up() {
		parent::set_up();

		if ( ! defined( 'HOUR_IN_SECONDS' ) ) {
			define( 'HOUR_IN_SECONDS', 3600 );
		}

		Functions\when( '__' )->returnArg();
		Functions\when( 'wp_parse_url' )->alias( 'parse_url' );
		Functions\when( 'home_url' )->justReturn( 'https://site.example.com' );
		Functions\when( 'wp_date' )->alias(
			function ( $format, $timestamp ) {
				return gmdate( $format, $timestamp );
			}
		);
		Functions\when( 'is_wp_error' )->alias(
			function ( $thing ) {
				return $thing instanceof \WP_Error;
			}
		);

		$this->service_config      = Mockery::mock( Config::class );
		$this->credentials = Mockery::mock( Credentials::class );
		$this->client      = Mockery::mock( Client::class );
		$this->store       = Mockery::mock( JobStore::class );
		$this->actions     = new Actions( $this->service_config, $this->credentials, $this->client, $this->store, new InputParser() );

		$this->service_config->shouldReceive( 'is_available' )->andReturn( true )->byDefault();
		$this->service_config->shouldReceive( 'get_url' )->andReturn( self::SERVICE )->byDefault();
		$this->store->shouldReceive( 'all' )->andReturn( [] )->byDefault();
	}

	private function job( array $changes = [] ): array {
		return array_merge(
			[
				'id'          => self::JOB_ID,
				'user_id'     => 7,
				'service_url' => self::SERVICE,
				'started'     => 1000000,
				'state'       => JobStore::RUNNING,
				'step'        => '',
				'error'       => '',
				'summary'     => null,
			],
			$changes
		);
	}

	private function result( string $kind, array $fields = [] ): ClientResult {
		return new ClientResult( $kind, $fields );
	}

	private function expect_lock(): void {
		$this->store->shouldReceive( 'lock' )->once()->andReturn( true );
		$this->store->shouldReceive( 'unlock' )->once();
	}

	/**
	 * Gets a start going up to the call of the service.
	 */
	private function start_until_the_call( ?array $active_after = null ): void {
		$this->expect_lock();
		$this->store->shouldReceive( 'abandon_stale' )->once()->andReturn( [] );
		// No active job before the start; afterwards, the job the start saved.
		$this->store->shouldReceive( 'active' )->andReturn( null, $active_after );
		$this->store->shouldReceive( 'save_starting' )->once()->with( 7, self::SERVICE );
		$this->credentials->shouldReceive( 'mint' )->once()->with( 7 )->andReturn( 'the password' );
	}

	// Consent.

	public function testConsentShouldBeSavedOrWithdrawn() {
		$this->credentials->shouldReceive( 'grant_consent' )->once()->with( 7 );
		$this->credentials->shouldReceive( 'withdraw_consent' )->once()->with( 7 );

		$this->assertTrue( $this->actions->consent( 7, true )['success'] );
		$this->assertTrue( $this->actions->consent( 7, false )['success'] );
	}

	// Start: refused before anything happens.

	public function testStartShouldBeRefusedWithTheReasonAndTouchNothingWhenUnavailable() {
		$this->service_config->shouldReceive( 'is_available' )->andReturn( false );
		$this->service_config->shouldReceive( 'missing' )->andReturn( [ 'The constant X is not defined.' ] );
		$this->store->shouldReceive( 'lock' )->never();
		$this->store->shouldReceive( 'save_starting' )->never();
		$this->credentials->shouldReceive( 'mint' )->never();
		$this->client->shouldReceive( 'start' )->never();

		$response = $this->actions->start( 7, 'admin', '', '' );

		$this->assertFalse( $response['success'] );
		$this->assertSame( 'unavailable', $response['code'] );
		$this->assertSame( 'The constant X is not defined.', $response['message'] );
	}

	public function testStartShouldGiveTheUnavailableReasonWhenNothingIsMissing() {
		$this->service_config->shouldReceive( 'is_available' )->andReturn( false );
		$this->service_config->shouldReceive( 'missing' )->andReturn( [] );
		$this->service_config->shouldReceive( 'unavailable_reason' )->andReturn( 'Needs HTTPS.' );
		$this->store->shouldReceive( 'lock' )->never();

		$this->assertSame( 'Needs HTTPS.', $this->actions->start( 7, 'admin', '', '' )['message'] );
	}

	public function testStartShouldRefuseBadPagesOrOptionsBeforeTheLock() {
		$this->store->shouldReceive( 'lock' )->never();
		$this->credentials->shouldReceive( 'mint' )->never();

		$pages = $this->actions->start( 7, 'admin', '', "/a/\n/b/\n/c/\n/d/" );
		$host  = $this->actions->start( 7, 'admin', '', 'https://other.com/a/' );
		$names = $this->actions->start( 7, 'admin', str_repeat( 'a', 101 ), '' );

		$this->assertSame( 'invalid_pages', $pages['code'] );
		$this->assertSame( 'invalid_pages', $host['code'] );
		$this->assertSame( 'invalid_options', $names['code'] );
	}

	public function testABusyLockShouldSaveNothingAndSayToTryAgain() {
		$this->store->shouldReceive( 'lock' )->once()->andReturn( false );
		$this->store->shouldReceive( 'unlock' )->never();
		$this->store->shouldReceive( 'save_starting' )->never();
		$this->credentials->shouldReceive( 'mint' )->never();

		$response = $this->actions->start( 7, 'admin', '', '' );

		$this->assertSame( 'busy', $response['code'] );
		$this->assertStringContainsString( 'try again', $response['message'] );
	}

	public function testStartShouldBeRefusedWhileAJobIsActive() {
		$active = $this->job();
		$this->expect_lock();
		$this->store->shouldReceive( 'abandon_stale' )->once()->andReturn( [] );
		$this->store->shouldReceive( 'active' )->once()->andReturn( $active );
		$this->store->shouldReceive( 'save_starting' )->never();
		$this->credentials->shouldReceive( 'mint' )->never();

		$response = $this->actions->start( 7, 'admin', '', '' );

		$this->assertSame( 'active', $response['code'] );
		$this->assertSame( $active, $response['job'] );
	}

	public function testAJobAbandonedAtStartShouldRevokeOnce() {
		$this->expect_lock();
		$this->store->shouldReceive( 'abandon_stale' )->once()->andReturn( [ $this->job() ] );
		$this->store->shouldReceive( 'active' )->andReturn( null, $this->job( [ 'state' => JobStore::STARTING, 'id' => '' ] ) );
		$this->store->shouldReceive( 'save_starting' )->once();
		$this->credentials->shouldReceive( 'mint' )->once()->andReturn( 'pw' );
		$this->client->shouldReceive( 'start' )->once()->andReturn( $this->result( ClientResult::TIMEOUT ) );
		$this->credentials->shouldReceive( 'revoke' )->once();

		$this->actions->start( 7, 'admin', '', '' );
	}

	// Start: the call.

	public function testStartShouldSendTheParsedPagesAndOptionsAndKeepTheJob() {
		$this->start_until_the_call();
		$this->client->shouldReceive( 'start' )->once()->with( 'admin', 'the password', [ 'https://site.example.com/about/' ], [ 'minify_css', 'Delay_JS' ] )->andReturn( $this->result( ClientResult::OK, [ 'job_id' => self::JOB_ID ] ) );
		$this->store->shouldReceive( 'set_running' )->once()->with( self::JOB_ID )->andReturn( true );
		$this->store->shouldReceive( 'get' )->with( self::JOB_ID )->andReturn( $this->job() );
		$this->credentials->shouldReceive( 'revoke' )->never();
		$this->store->shouldReceive( 'drop_starting' )->never();

		$response = $this->actions->start( 7, 'admin', "minify_css,\nDelay_JS", '/about/' );

		$this->assertTrue( $response['success'] );
		$this->assertSame( 'started', $response['code'] );
		$this->assertSame( self::JOB_ID, $response['job']['id'] );
	}

	public function testAnEmptyOptionsAndPagesFieldShouldSendNothingExtra() {
		$this->start_until_the_call();
		$this->client->shouldReceive( 'start' )->once()->with( 'admin', 'the password', [], [] )->andReturn( $this->result( ClientResult::OK, [ 'job_id' => self::JOB_ID ] ) );
		$this->store->shouldReceive( 'set_running' )->andReturn( true );
		$this->store->shouldReceive( 'get' )->andReturn( $this->job() );

		$this->assertTrue( $this->actions->start( 7, 'admin', '', '' )['success'] );
	}

	public function testAMintErrorShouldDropTheJobAndRevoke() {
		$this->expect_lock();
		$this->store->shouldReceive( 'abandon_stale' )->andReturn( [] );
		$this->store->shouldReceive( 'active' )->andReturn( null );
		$this->store->shouldReceive( 'save_starting' )->once();
		$error = Mockery::mock( 'WP_Error' );
		$error->shouldReceive( 'get_error_code' )->andReturn( 'some_error' );
		$error->shouldReceive( 'get_error_message' )->andReturn( 'It failed.' );
		$this->credentials->shouldReceive( 'mint' )->once()->andReturn( $error );
		$this->credentials->shouldReceive( 'revoke' )->once();
		$this->store->shouldReceive( 'drop_starting' )->once();
		$this->client->shouldReceive( 'start' )->never();

		$response = $this->actions->start( 7, 'admin', '', '' );

		$this->assertSame( 'some_error', $response['code'] );
		$this->assertSame( 'It failed.', $response['message'] );
	}

	public function testAMissingConsentShouldAskToTickTheBox() {
		$this->expect_lock();
		$this->store->shouldReceive( 'abandon_stale' )->andReturn( [] );
		$this->store->shouldReceive( 'active' )->andReturn( null );
		$this->store->shouldReceive( 'save_starting' )->once();
		$error = Mockery::mock( 'WP_Error' );
		$error->shouldReceive( 'get_error_code' )->andReturn( 'wap_client_consent_required' );
		$this->credentials->shouldReceive( 'mint' )->andReturn( $error );
		$this->credentials->shouldReceive( 'revoke' )->once();
		$this->store->shouldReceive( 'drop_starting' )->once();

		$this->assertStringContainsString( 'consent box', $this->actions->start( 7, 'admin', '', '' )['message'] );
	}

	public function failedStartProvider() {
		return [
			'400 invalid'      => [ ClientResult::INVALID, [ 'http_status' => 400, 'message' => 'Refused.', 'options' => [ 'minify_css' ] ] ],
			'401 unauthorized' => [ ClientResult::UNAUTHORIZED, [ 'http_status' => 401, 'message' => 'Secret.' ] ],
			'429 busy'         => [ ClientResult::BUSY, [ 'http_status' => 429, 'message' => 'Busy.', 'retry_after' => 30 ] ],
			'503 busy'         => [ ClientResult::BUSY, [ 'http_status' => 503, 'message' => 'Down.', 'retry_after' => 60 ] ],
			'network error'    => [ ClientResult::ERROR, [ 'message' => 'No route.' ] ],
			'refused'          => [ ClientResult::REFUSED, [ 'message' => 'No license.' ] ],
			'too large'        => [ ClientResult::TOO_LARGE, [ 'http_status' => 201, 'message' => 'Large.' ] ],
			'invalid response' => [ ClientResult::INVALID_RESPONSE, [ 'http_status' => 201, 'message' => 'Unreadable.' ] ],
		];
	}

	/**
	 * @dataProvider failedStartProvider
	 */
	public function testAFailedStartShouldRevokeTheNewPasswordAndDropTheJob( $kind, $fields ) {
		$this->start_until_the_call();
		$this->client->shouldReceive( 'start' )->once()->andReturn( $this->result( $kind, $fields ) );
		$this->credentials->shouldReceive( 'revoke' )->once();
		$this->store->shouldReceive( 'drop_starting' )->once();
		$this->store->shouldReceive( 'set_running' )->never();

		$response = $this->actions->start( 7, 'admin', '', '' );

		$this->assertFalse( $response['success'] );
		$this->assertSame( $kind, $response['code'] );
		$this->assertSame( $fields['message'], $response['message'] );
		$this->assertSame( $fields['options'] ?? [], $response['service_options'] );
		$this->assertSame( $fields['retry_after'] ?? 0, $response['retry_after'] );
	}

	public function testAConflictShouldRevokeAndTrackTheExistingJob() {
		$this->start_until_the_call();
		$this->client->shouldReceive( 'start' )->once()->andReturn( $this->result( ClientResult::CONFLICT, [ 'http_status' => 409, 'job_id' => self::OTHER, 'message' => 'Already running.' ] ) );
		$this->credentials->shouldReceive( 'revoke' )->once();
		$this->store->shouldReceive( 'track_existing' )->once()->with( self::OTHER )->andReturn( true );
		$this->store->shouldReceive( 'drop_starting' )->never();
		$this->store->shouldReceive( 'get' )->with( self::OTHER )->andReturn( $this->job( [ 'id' => self::OTHER, 'user_id' => 0 ] ) );

		$response = $this->actions->start( 7, 'admin', '', '' );

		$this->assertSame( ClientResult::CONFLICT, $response['code'] );
		$this->assertSame( self::OTHER, $response['job']['id'] );
	}

	public function conflictWithoutAUsableIdProvider() {
		return [
			'no id'      => [ '' ],
			'bad pattern' => [ 'not-a-job-id' ],
		];
	}

	/**
	 * @dataProvider conflictWithoutAUsableIdProvider
	 */
	public function testAConflictWithAnUnusableJobIdShouldNotLeaveAStartingJobBehind( $job_id ) {
		$this->start_until_the_call();
		$this->client->shouldReceive( 'start' )->once()->andReturn( $this->result( ClientResult::CONFLICT, [ 'http_status' => 409, 'job_id' => $job_id, 'message' => 'Already running.' ] ) );
		$this->credentials->shouldReceive( 'revoke' )->once();
		$this->store->shouldReceive( 'track_existing' )->once()->with( $job_id )->andReturn( false );
		$this->store->shouldReceive( 'drop_starting' )->once();

		$response = $this->actions->start( 7, 'admin', '', '' );

		$this->assertSame( ClientResult::CONFLICT, $response['code'] );
		$this->assertNull( $response['job'] );
	}

	public function testATimeoutShouldKeepThePasswordAndTheJobAndSayWhenStartIsBack() {
		$this->start_until_the_call( $this->job( [ 'state' => JobStore::STARTING, 'id' => '', 'started' => 1000000 ] ) );
		$this->client->shouldReceive( 'start' )->once()->andReturn( $this->result( ClientResult::TIMEOUT, [ 'message' => 'Unknown.' ] ) );
		$this->credentials->shouldReceive( 'revoke' )->never();
		$this->store->shouldReceive( 'drop_starting' )->never();
		$this->store->shouldReceive( 'set_running' )->never();

		$response = $this->actions->start( 7, 'admin', '', '' );

		$this->assertSame( 'timeout', $response['code'] );
		$this->assertStringContainsString( gmdate( 'H:i', 1000000 + 3600 ), $response['message'] );
	}

	public function testAServiceIdThatCannotBeTrackedShouldKeepThePassword() {
		$this->start_until_the_call( $this->job( [ 'state' => JobStore::STARTING, 'id' => '' ] ) );
		$this->client->shouldReceive( 'start' )->once()->andReturn( $this->result( ClientResult::OK, [ 'job_id' => 'weird' ] ) );
		$this->store->shouldReceive( 'set_running' )->once()->with( 'weird' )->andReturn( false );
		$this->credentials->shouldReceive( 'revoke' )->never();

		$this->assertSame( 'untracked', $this->actions->start( 7, 'admin', '', '' )['code'] );
	}

	public function testTheLockShouldBeReleasedEvenWhenTheCallThrows() {
		$this->start_until_the_call();
		$this->client->shouldReceive( 'start' )->once()->andThrow( new \RuntimeException( 'boom' ) );

		$this->expectException( \RuntimeException::class );

		$this->actions->start( 7, 'admin', '', '' );
	}

	// Status.

	public function testStatusWithoutAJobShouldSayThereIsNone() {
		$this->store->shouldReceive( 'active' )->andReturn( null );
		$this->client->shouldReceive( 'status' )->never();

		$this->assertSame( 'no_job', $this->actions->status( '' )['code'] );
		$this->assertSame( 'no_job', $this->actions->status( 'not a job id' )['code'] );
	}

	public function testAMoveToFinalShouldRevokeOnce() {
		$job = $this->job();
		$this->store->shouldReceive( 'get' )->with( self::JOB_ID )->andReturn( $job );
		$this->client->shouldReceive( 'status' )->once()->with( self::SERVICE, self::JOB_ID )->andReturn( $this->result( ClientResult::OK, [ 'data' => [ 'state' => 'succeeded' ] ] ) );
		$this->expect_lock();
		$this->store->shouldReceive( 'apply_status' )->once()->with( self::JOB_ID, [ 'state' => 'succeeded' ] )->andReturn( true );
		$this->store->shouldReceive( 'abandon_stale' )->once()->andReturn( [] );
		$this->credentials->shouldReceive( 'revoke' )->once();

		$this->assertTrue( $this->actions->status( self::JOB_ID )['success'] );
	}

	public function testRefreshingAFinalJobShouldNotRevoke() {
		$this->store->shouldReceive( 'get' )->andReturn( $this->job( [ 'state' => JobStore::FINAL ] ) );
		$this->client->shouldReceive( 'status' )->andReturn( $this->result( ClientResult::OK, [ 'data' => [ 'state' => 'succeeded' ] ] ) );
		$this->expect_lock();
		$this->store->shouldReceive( 'apply_status' )->once()->andReturn( false );
		$this->store->shouldReceive( 'abandon_stale' )->andReturn( [] );
		$this->credentials->shouldReceive( 'revoke' )->never();

		$this->assertTrue( $this->actions->status( self::JOB_ID )['success'] );
	}

	public function testAnOlderAnswerShouldNotOverwriteAJobAnotherRequestJustFinished() {
		$this->store->shouldReceive( 'get' )->with( self::JOB_ID )->andReturn( $this->job( [ 'state' => JobStore::FINAL ] ) );
		$this->client->shouldReceive( 'status' )->once()->andReturn( $this->result( ClientResult::OK, [ 'data' => [ 'state' => 'running', 'step' => 'old' ] ] ) );
		$this->expect_lock();
		$this->store->shouldReceive( 'apply_status' )->never();
		$this->store->shouldReceive( 'abandon_stale' )->andReturn( [] );
		$this->credentials->shouldReceive( 'revoke' )->never();

		$this->assertTrue( $this->actions->status( self::JOB_ID )['success'] );
	}

	public function testAJobThatVanishedWhileAskingShouldNotBeApplied() {
		$this->store->shouldReceive( 'get' )->with( self::JOB_ID )->andReturn( $this->job(), null );
		$this->client->shouldReceive( 'status' )->once()->andReturn( $this->result( ClientResult::OK, [ 'data' => [ 'state' => 'succeeded' ] ] ) );
		$this->expect_lock();
		$this->store->shouldReceive( 'apply_status' )->never();
		$this->store->shouldReceive( 'abandon_stale' )->andReturn( [] );
		$this->store->shouldReceive( 'active' )->andReturn( null );
		$this->credentials->shouldReceive( 'revoke' )->never();

		$this->actions->status( self::JOB_ID );
	}

	public function unreadableProvider() {
		return [
			'404'              => [ ClientResult::NOT_FOUND, 404 ],
			'400'              => [ ClientResult::INVALID, 400 ],
			'too large'        => [ ClientResult::TOO_LARGE, 200 ],
			'invalid response' => [ ClientResult::INVALID_RESPONSE, 200 ],
			'network error'    => [ ClientResult::ERROR, 0 ],
			'timeout'          => [ ClientResult::TIMEOUT, 0 ],
		];
	}

	/**
	 * @dataProvider unreadableProvider
	 */
	public function testAStatusThatCannotBeReadShouldKeepTheJobActiveAndNeverRevoke( $kind, $http ) {
		$job = $this->job();
		$this->store->shouldReceive( 'get' )->with( self::JOB_ID )->andReturn( $job );
		$this->client->shouldReceive( 'status' )->andReturn( $this->result( $kind, [ 'http_status' => $http, 'message' => 'Plain message.' ] ) );
		$this->expect_lock();
		$this->store->shouldReceive( 'apply_status' )->never();
		$this->store->shouldReceive( 'abandon_stale' )->once()->andReturn( [] );
		$this->credentials->shouldReceive( 'revoke' )->never();

		$response = $this->actions->status( self::JOB_ID );

		$this->assertFalse( $response['success'] );
		$this->assertSame( $kind, $response['code'] );
		$this->assertSame( 'Plain message.', $response['message'] );
		$this->assertSame( JobStore::RUNNING, $response['job']['state'] );
	}

	public function testAJobTooOldShouldBeAbandonedAndRevokedWhateverTheServiceAnswered() {
		$this->store->shouldReceive( 'get' )->andReturn( $this->job() );
		$this->client->shouldReceive( 'status' )->andReturn( $this->result( ClientResult::NOT_FOUND, [ 'message' => 'Gone.' ] ) );
		$this->expect_lock();
		$this->store->shouldReceive( 'abandon_stale' )->once()->andReturn( [ $this->job() ] );
		$this->credentials->shouldReceive( 'revoke' )->once();

		$this->actions->status( self::JOB_ID );
	}

	public function testABusyLockShouldShowTheServiceAnswerAndSaveNothing() {
		$this->store->shouldReceive( 'get' )->andReturn( $this->job() );
		$this->client->shouldReceive( 'status' )->andReturn( $this->result( ClientResult::OK, [ 'data' => [ 'state' => 'running', 'step' => 'x' ] ] ) );
		$this->store->shouldReceive( 'lock' )->once()->andReturn( false );
		$this->store->shouldReceive( 'unlock' )->never();
		$this->store->shouldReceive( 'apply_status' )->never();
		$this->store->shouldReceive( 'abandon_stale' )->never();
		$this->credentials->shouldReceive( 'revoke' )->never();

		$response = $this->actions->status( self::JOB_ID );

		$this->assertSame( 'busy', $response['code'] );
		$this->assertSame( [ 'state' => 'running', 'step' => 'x' ], $response['service'] );
		$this->assertStringContainsString( 'Refresh', $response['message'] );
	}

	public function testAJobStillStartingHasNoServiceIdSoTheServiceIsNotAsked() {
		$job = $this->job( [ 'id' => '', 'state' => JobStore::STARTING ] );
		$this->store->shouldReceive( 'active' )->andReturn( $job );
		$this->client->shouldReceive( 'status' )->never();
		$this->expect_lock();
		$this->store->shouldReceive( 'apply_status' )->never();
		$this->store->shouldReceive( 'abandon_stale' )->once()->andReturn( [ $job ] );
		$this->store->shouldReceive( 'get' )->with( '' )->andReturn( null );
		$this->credentials->shouldReceive( 'revoke' )->once();

		$this->assertSame( 'not_started', $this->actions->status( '' )['code'] );
	}

	// Cancel.

	public function testACancelShouldKeepThePasswordAndMarkTheJob() {
		$this->store->shouldReceive( 'get' )->with( self::JOB_ID )->andReturn( $this->job() );
		$this->client->shouldReceive( 'cancel' )->once()->with( self::SERVICE, self::JOB_ID )->andReturn( $this->result( ClientResult::OK, [ 'http_status' => 202 ] ) );
		$this->expect_lock();
		$this->store->shouldReceive( 'mark_cancel_requested' )->once()->with( self::JOB_ID )->andReturn( true );
		$this->store->shouldReceive( 'mark_cancel_failed' )->never();
		$this->credentials->shouldReceive( 'revoke' )->never();

		$response = $this->actions->cancel( self::JOB_ID );

		$this->assertTrue( $response['success'] );
		$this->assertSame( 'cancel_requested', $response['code'] );
	}

	public function testAFailedCancelShouldStayAvailableAndNeverRevoke() {
		$this->store->shouldReceive( 'get' )->with( self::JOB_ID )->andReturn( $this->job() );
		$this->client->shouldReceive( 'cancel' )->andReturn( $this->result( ClientResult::ERROR, [ 'message' => 'No route.' ] ) );
		$this->expect_lock();
		$this->store->shouldReceive( 'mark_cancel_failed' )->once()->with( self::JOB_ID );
		$this->store->shouldReceive( 'mark_cancel_requested' )->never();
		$this->credentials->shouldReceive( 'revoke' )->never();

		$response = $this->actions->cancel( self::JOB_ID );

		$this->assertFalse( $response['success'] );
		$this->assertSame( 'No route.', $response['message'] );
	}

	public function testACancelAfterTheTestEndedShouldRefreshTheStatusInstead() {
		$this->store->shouldReceive( 'get' )->andReturn( $this->job() );
		$this->client->shouldReceive( 'cancel' )->once()->andReturn( $this->result( ClientResult::FINISHED, [ 'http_status' => 409 ] ) );
		$this->client->shouldReceive( 'status' )->once()->andReturn( $this->result( ClientResult::OK, [ 'data' => [ 'state' => 'succeeded' ] ] ) );
		$this->expect_lock();
		$this->store->shouldReceive( 'apply_status' )->once()->andReturn( true );
		$this->store->shouldReceive( 'abandon_stale' )->andReturn( [] );
		$this->store->shouldReceive( 'mark_cancel_failed' )->never();
		$this->credentials->shouldReceive( 'revoke' )->once();

		$this->assertSame( 'status', $this->actions->cancel( self::JOB_ID )['code'] );
	}

	public function testACancelThatArrivesAfterTheJobEndedShouldNotPromiseThePasswordStays() {
		$this->store->shouldReceive( 'get' )->with( self::JOB_ID )->andReturn( $this->job(), $this->job( [ 'state' => JobStore::ABANDONED ] ) );
		$this->client->shouldReceive( 'cancel' )->andReturn( $this->result( ClientResult::OK, [ 'http_status' => 202 ] ) );
		$this->expect_lock();
		$this->store->shouldReceive( 'mark_cancel_requested' )->once()->andReturn( false );
		$this->credentials->shouldReceive( 'revoke' )->never();

		$response = $this->actions->cancel( self::JOB_ID );

		$this->assertFalse( $response['success'] );
		$this->assertSame( 'cancel_late', $response['code'] );
		$this->assertSame( JobStore::ABANDONED, $response['job']['state'] );
	}

	public function testABusyLockShouldNotSaveTheCancelAndShouldSayToRefresh() {
		$this->store->shouldReceive( 'get' )->andReturn( $this->job() );
		$this->client->shouldReceive( 'cancel' )->andReturn( $this->result( ClientResult::OK, [ 'http_status' => 202 ] ) );
		$this->store->shouldReceive( 'lock' )->once()->andReturn( false );
		$this->store->shouldReceive( 'mark_cancel_requested' )->never();
		$this->store->shouldReceive( 'mark_cancel_failed' )->never();
		$this->credentials->shouldReceive( 'revoke' )->never();

		$response = $this->actions->cancel( self::JOB_ID );

		$this->assertSame( 'busy', $response['code'] );
		$this->assertStringContainsString( 'accepted the cancel', $response['message'] );
	}

	public function notCancellableProvider() {
		return [
			'starting'         => [ [ 'state' => JobStore::STARTING, 'id' => '' ], 'not_started' ],
			'final'            => [ [ 'state' => JobStore::FINAL ], 'not_running' ],
			'abandoned'        => [ [ 'state' => JobStore::ABANDONED ], 'not_running' ],
			'cancel requested' => [ [ 'state' => JobStore::CANCEL_REQUESTED ], 'not_running' ],
		];
	}

	/**
	 * @dataProvider notCancellableProvider
	 */
	public function testAJobThatCannotBeCancelledShouldNotCallTheService( $changes, $code ) {
		$this->store->shouldReceive( 'get' )->andReturn( $this->job( $changes ) );
		$this->store->shouldReceive( 'lock' )->never();
		$this->client->shouldReceive( 'cancel' )->never();

		$this->assertSame( $code, $this->actions->cancel( self::JOB_ID )['code'] );
	}

	public function testCancelWithoutAJobShouldSayThereIsNone() {
		$this->store->shouldReceive( 'active' )->andReturn( null );

		$this->assertSame( 'no_job', $this->actions->cancel( '' )['code'] );
	}

	// Clean-up when the settings page opens.

	public function testTheSettingsPageShouldTakeNoLockWithoutAStaleJob() {
		$this->store->shouldReceive( 'has_stale' )->once()->andReturn( false );
		$this->store->shouldReceive( 'lock' )->never();
		$this->store->shouldReceive( 'abandon_stale' )->never();
		$this->credentials->shouldReceive( 'revoke' )->never();

		$this->actions->maybe_abandon_stale();
	}

	public function testTheSettingsPageShouldSkipQuietlyWhenTheLockIsBusy() {
		$this->store->shouldReceive( 'has_stale' )->andReturn( true );
		$this->store->shouldReceive( 'lock' )->once()->andReturn( false );
		$this->store->shouldReceive( 'abandon_stale' )->never();
		$this->store->shouldReceive( 'unlock' )->never();

		$this->actions->maybe_abandon_stale();
	}

	public function testTheSettingsPageShouldAbandonAStaleJobAndRevoke() {
		$this->store->shouldReceive( 'has_stale' )->andReturn( true );
		$this->expect_lock();
		$this->store->shouldReceive( 'abandon_stale' )->once()->andReturn( [ $this->job() ] );
		$this->credentials->shouldReceive( 'revoke' )->once();

		$this->actions->maybe_abandon_stale();
	}

	public function testTheSettingsPageShouldNotRevokeWhenNothingWasAbandoned() {
		$this->store->shouldReceive( 'has_stale' )->andReturn( true );
		$this->expect_lock();
		$this->store->shouldReceive( 'abandon_stale' )->once()->andReturn( [] );
		$this->credentials->shouldReceive( 'revoke' )->never();

		$this->actions->maybe_abandon_stale();
	}
}
