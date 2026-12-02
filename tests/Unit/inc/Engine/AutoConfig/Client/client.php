<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Client;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Admin\Options_Data;
use WP_Rocket\Engine\AutoConfig\Client;
use WP_Rocket\Engine\AutoConfig\ClientResult;
use WP_Rocket\Engine\AutoConfig\Config;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Client
 *
 * @group AutoConfig
 */
class TestClient extends TestCase {
	const SERVICE  = 'https://service.example.com';
	const JOB_ID   = 'CONFIG--01HZX0000000000000000000AA';
	const PASSWORD = 'pass word 1234 abcd';
	const KEY      = 'LICENSEKEY123456';

	private $options;
	private $client;
	private $calls = [];
	private $response;
	private $filters_seen = [];

	public function set_up() {
		parent::set_up();

		if ( ! defined( 'DAY_IN_SECONDS' ) ) {
			define( 'DAY_IN_SECONDS', 86400 );
		}

		$this->constants['WP_ROCKET_AUTOCONFIG_URL'] = self::SERVICE;
		$this->calls                                 = [];
		$this->filters_seen                          = [];

		$this->options = Mockery::mock( Options_Data::class );
		$this->options->shouldReceive( 'get' )->with( 'consumer_email', '' )->andReturn( 'owner@example.com' )->byDefault();
		$this->options->shouldReceive( 'get' )->with( 'consumer_key', '' )->andReturn( self::KEY )->byDefault();

		Functions\when( '__' )->returnArg();
		Functions\when( 'wp_parse_url' )->alias( 'parse_url' );
		Functions\when( 'home_url' )->alias(
			function ( $path = '' ) {
				return 'https://site.example.com' . $path;
			}
		);
		Functions\when( 'trailingslashit' )->alias(
			function ( $value ) {
				return rtrim( $value, '/' ) . '/';
			}
		);
		Functions\when( 'wp_json_encode' )->alias( 'json_encode' );
		Functions\when( 'wp_strip_all_tags' )->alias( 'strip_tags' );
		Functions\when( 'is_wp_error' )->alias(
			function ( $thing ) {
				return $thing instanceof \WP_Error;
			}
		);
		Functions\when( 'wp_remote_retrieve_response_code' )->alias(
			function ( $response ) {
				return $response['response']['code'];
			}
		);
		Functions\when( 'wp_remote_retrieve_body' )->alias(
			function ( $response ) {
				return $response['body'];
			}
		);
		Functions\when( 'wp_remote_retrieve_header' )->alias(
			function ( $response, $name ) {
				return $response['headers'][ $name ] ?? '';
			}
		);

		$recorder = function ( $method ) {
			return function ( $url, $args ) use ( $method ) {
				$this->calls[]      = [
					'method' => $method,
					'url'    => $url,
					'args'   => $args,
				];
				$this->filters_seen = [
					'host' => false !== has_filter( 'http_request_host_is_external' ),
					'port' => false !== has_filter( 'http_allowed_safe_ports' ),
				];

				return $this->response;
			};
		};

		Functions\when( 'wp_safe_remote_post' )->alias( $recorder( 'POST' ) );
		Functions\when( 'wp_safe_remote_get' )->alias( $recorder( 'GET' ) );

		$this->client = new Client( new Config(), $this->options );
	}

	private function answer( int $code, $body = '', array $headers = [] ): void {
		$this->response = [
			'response' => [ 'code' => $code ],
			'body'     => is_array( $body ) ? json_encode( $body ) : $body,
			'headers'  => $headers,
		];
	}

	private function status_body(): array {
		return [
			'jobId'           => self::JOB_ID,
			'state'           => 'running',
			'step'            => [
				'type'   => 'check',
				'status' => 'running',
			],
			'cancelRequested' => false,
			'error'           => null,
			'secret_field'    => 'must not be returned',
			'result'          => null,
		];
	}

	public function testStartShouldSendTheBodyWithoutOptions() {
		$this->answer( 201, [ 'jobId' => self::JOB_ID ] );

		$result = $this->client->start( 'admin', self::PASSWORD, [ 'https://site.example.com/about/' ] );

		$this->assertTrue( $result->is_ok() );
		$this->assertSame( self::JOB_ID, $result->job_id() );

		$call = $this->calls[0];
		$this->assertSame( 'POST', $call['method'] );
		$this->assertSame( 'https://service.example.com/jobs', $call['url'] );

		$body = json_decode( $call['args']['body'], true );
		$this->assertSame( 'https://site.example.com', $body['siteUrl'] );
		$this->assertSame( 'admin', $body['wpUsername'] );
		$this->assertSame( self::PASSWORD, $body['applicationPassword'] );
		$this->assertSame( 'owner@example.com', $body['licenseEmail'] );
		$this->assertSame( self::KEY, $body['licenseKey'] );
		$this->assertSame(
			[
				[
					'id'  => 'home',
					'url' => 'https://site.example.com/',
				],
				[
					'id'  => 'page_1',
					'url' => 'https://site.example.com/about/',
				],
			],
			$body['targets']
		);
		$this->assertArrayNotHasKey( 'options', $body );
	}

	public function testStartShouldSendTheExactOptionsTyped() {
		$this->answer( 201, [ 'jobId' => self::JOB_ID ] );

		$this->client->start( 'admin', self::PASSWORD, [], [ 'Delay_JS', 'minify_css' ] );

		$body = json_decode( $this->calls[0]['args']['body'], true );
		$this->assertSame( [ 'Delay_JS', 'minify_css' ], $body['options'] );
	}

	public function testShouldNotFollowRedirectsAndSendNoServiceSecret() {
		$this->answer( 201, [ 'jobId' => self::JOB_ID ] );

		$this->client->start( 'admin', self::PASSWORD );

		$args = $this->calls[0]['args'];
		$this->assertSame( 0, $args['redirection'] );
		$this->assertSame( 30, $args['timeout'] );
		foreach ( array_keys( $args['headers'] ) as $name ) {
			$this->assertStringNotContainsStringIgnoringCase( 'secret', $name );
		}
		$this->assertArrayNotHasKey( 'x-license-email', $args['headers'] );
	}

	public function statusCodeProvider() {
		return [
			'400'                => [ 400, [ 'message' => 'bad', 'options' => [ 'nope', 5 ] ], [], ClientResult::INVALID ],
			'401'                => [ 401, [], [], ClientResult::UNAUTHORIZED ],
			'404'                => [ 404, [], [], ClientResult::NOT_FOUND ],
			'409'                => [ 409, [ 'jobId' => self::JOB_ID ], [], ClientResult::CONFLICT ],
			'429'                => [ 429, [], [ 'retry-after' => '120' ], ClientResult::BUSY ],
			'503'                => [ 503, [], [ 'retry-after' => '30' ], ClientResult::BUSY ],
			'500'                => [ 500, 'not json', [], ClientResult::ERROR ],
			'redirect'           => [ 302, '', [], ClientResult::ERROR ],
		];
	}

	/**
	 * @dataProvider statusCodeProvider
	 */
	public function testStartShouldGiveEachStatusItsOwnMessage( $code, $body, $headers, $kind ) {
		$this->answer( $code, $body, $headers );

		$result = $this->client->start( 'admin', self::PASSWORD );

		$this->assertFalse( $result->is_ok() );
		$this->assertSame( $kind, $result->kind() );
		$this->assertSame( $code, $result->http_status() );
		$this->assertNotSame( '', $result->message() );
	}

	public function testConflictShouldReturnTheRunningJobId() {
		$this->answer( 409, [ 'jobId' => self::JOB_ID ] );

		$this->assertSame( self::JOB_ID, $this->client->start( 'admin', self::PASSWORD )->job_id() );
	}

	public function testBusyShouldCarryRetryAfter() {
		$this->answer( 429, [], [ 'retry-after' => '120' ] );

		$this->assertSame( 120, $this->client->start( 'admin', self::PASSWORD )->retry_after() );
	}

	public function testInvalidShouldCarryTheServiceOptionList() {
		$this->answer( 400, [ 'options' => [ 'nope', 5, 'other' ] ] );

		$this->assertSame( [ 'nope', 'other' ], $this->client->start( 'admin', self::PASSWORD )->options() );
	}

	public function testTimeoutShouldBeReportedApart() {
		$error = Mockery::mock( 'WP_Error' );
		$error->shouldReceive( 'get_error_message' )->andReturn( 'cURL error 28: Operation timed out after 30001 milliseconds' );
		$this->response = $error;

		$this->assertSame( ClientResult::TIMEOUT, $this->client->start( 'admin', self::PASSWORD )->kind() );
	}

	/**
	 * @dataProvider providerDroppedConnection
	 */
	public function testADroppedConnectionAfterSendingShouldBeAnUnknownOutcome( $message ) {
		$error = Mockery::mock( 'WP_Error' );
		$error->shouldReceive( 'get_error_message' )->andReturn( $message );
		$this->response = $error;

		$this->assertSame( ClientResult::TIMEOUT, $this->client->start( 'admin', self::PASSWORD )->kind() );
	}

	public function providerDroppedConnection() {
		return [
			'empty reply' => [ 'cURL error 52: Empty reply from server' ],
			'recv failure' => [ 'cURL error 56: Recv failure: Connection reset by peer' ],
		];
	}

	public function testErrorAndFailureReasonShouldBeCleanedBeforeBeingKept() {
		$body                      = $this->status_body();
		$body['error']             = '<b>boom</b> ' . self::KEY;
		$body['result']['failure'] = [ 'reason' => '<script>x</script>bad ' . self::KEY ];
		$this->answer( 200, $body );

		$data = $this->client->status( self::SERVICE, self::JOB_ID )->data();

		$this->assertStringNotContainsString( '<', $data['error'] );
		$this->assertStringNotContainsString( self::KEY, $data['error'] );
		$this->assertStringNotContainsString( '<', $data['summary']['failure_reason'] );
		$this->assertStringNotContainsString( self::KEY, $data['summary']['failure_reason'] );
	}

	public function testOtherNetworkErrorsShouldNotBeATimeout() {
		$error = Mockery::mock( 'WP_Error' );
		$error->shouldReceive( 'get_error_message' )->andReturn( 'cURL error 6: Could not resolve host' );
		$this->response = $error;

		$result = $this->client->start( 'admin', self::PASSWORD );

		$this->assertSame( ClientResult::ERROR, $result->kind() );
		$this->assertStringContainsString( 'Could not resolve host', $result->message() );
	}

	public function testStartShouldRefuseWithoutAddressOrLicense() {
		$this->constants = [];
		$this->assertSame( ClientResult::REFUSED, $this->client->start( 'admin', self::PASSWORD )->kind() );

		$this->constants['WP_ROCKET_AUTOCONFIG_URL'] = self::SERVICE;
		$options = Mockery::mock( Options_Data::class );
		$options->shouldReceive( 'get' )->with( 'consumer_email', '' )->andReturn( '' );
		$options->shouldReceive( 'get' )->with( 'consumer_key', '' )->andReturn( self::KEY );
		$client = new Client( new Config(), $options );
		$this->assertSame( ClientResult::REFUSED, $client->start( 'admin', self::PASSWORD )->kind() );

		$this->assertSame( [], $this->calls );
	}

	public function testStartShouldRefuseAnInvalidStart201() {
		$this->answer( 201, [ 'other' => 'x' ] );
		$this->assertSame( ClientResult::INVALID_RESPONSE, $this->client->start( 'admin', self::PASSWORD )->kind() );

		$this->answer( 201, 'not json' );
		$this->assertSame( ClientResult::INVALID_RESPONSE, $this->client->start( 'admin', self::PASSWORD )->kind() );
	}

	public function testStatusShouldSendTheCurrentLicenseEmailAndReturnOnlyParsedFields() {
		$this->answer( 200, $this->status_body() );

		$result = $this->client->status( self::SERVICE, self::JOB_ID );

		$this->assertTrue( $result->is_ok() );
		$call = $this->calls[0];
		$this->assertSame( 'GET', $call['method'] );
		$this->assertSame( 'https://service.example.com/jobs/' . self::JOB_ID, $call['url'] );
		$this->assertSame( 'owner@example.com', $call['args']['headers']['x-license-email'] );
		$this->assertSame( 8388608, $call['args']['limit_response_size'] );
		$this->assertSame(
			[
				'state'            => 'running',
				'step'             => 'check',
				'error'            => '',
				'cancel_requested' => false,
				'summary'          => null,
			],
			$result->data()
		);
		$this->assertStringNotContainsString( 'must not be returned', json_encode( $result->data() ) );
	}

	public function testStatusShouldSummariseAFinishedJob() {
		$body           = $this->status_body();
		$body['state']  = 'failed';
		$body['error']  = 'finalize_failed';
		$body['result'] = [
			'outcome'  => 'failed',
			'failure'  => [ 'reason' => 'finalize_failed', 'message' => 'long text' ],
			'enabled'  => [ [ 'option' => 'a' ], [ 'option' => 'b' ] ],
			'disabled' => [ [ 'options' => [ 'c' ] ] ],
			'restore'  => [ 'verified' => true ],
		];
		$this->answer( 200, $body );

		$this->assertSame(
			[
				'outcome'          => 'failed',
				'restore_verified' => true,
				'enabled'          => 2,
				'disabled'         => 1,
				'failure_reason'   => 'finalize_failed',
			],
			$this->client->status( self::SERVICE, self::JOB_ID )->data()['summary']
		);
	}

	public function testStatusShouldRefuseABodyAtTheLimitButReadOneBelow() {
		$padding = function ( int $length ) {
			$body = json_encode( $this->status_body() );

			return $body . str_repeat( ' ', $length - strlen( $body ) );
		};

		$this->answer( 200, $padding( Client::STATUS_LIMIT ) );
		$too_large = $this->client->status( self::SERVICE, self::JOB_ID );
		$this->assertSame( ClientResult::TOO_LARGE, $too_large->kind() );
		$this->assertTrue( $too_large->is_unreadable() );
		$this->assertSame( [], $too_large->data() );

		$this->answer( 200, $padding( Client::STATUS_LIMIT - 1 ) );
		$this->assertTrue( $this->client->status( self::SERVICE, self::JOB_ID )->is_ok() );
	}

	public function testStatusShouldTreatBadBodiesAndMissingJobsAsUnreadable() {
		$this->answer( 200, 'not json' );
		$result = $this->client->status( self::SERVICE, self::JOB_ID );
		$this->assertSame( ClientResult::INVALID_RESPONSE, $result->kind() );
		$this->assertTrue( $result->is_unreadable() );

		$this->answer( 404 );
		$this->assertTrue( $this->client->status( self::SERVICE, self::JOB_ID )->is_unreadable() );

		$this->answer( 400, [ 'error' => 'missing_owner' ] );
		$this->assertTrue( $this->client->status( self::SERVICE, self::JOB_ID )->is_unreadable() );

		$this->answer( 500 );
		$this->assertFalse( $this->client->status( self::SERVICE, self::JOB_ID )->is_unreadable() );
	}

	public function savedUrlProvider() {
		return [
			'other host'  => [ 'https://evil.example.org' ],
			'other port'  => [ 'https://service.example.com:8443' ],
			'http'        => [ 'http://service.example.com' ],
			'credentials' => [ 'https://user:pass@service.example.com' ],
			'empty'       => [ '' ],
		];
	}

	/**
	 * @dataProvider savedUrlProvider
	 */
	public function testShouldRefuseASavedAddressThatDoesNotMatchBeforeAnyRequest( $saved ) {
		$this->answer( 200, $this->status_body() );

		foreach ( [ 'status', 'cancel', 'job' ] as $method ) {
			$result = $this->client->$method( $saved, self::JOB_ID );

			$this->assertSame( ClientResult::REFUSED, $result->kind() );
		}

		$this->assertSame( [], $this->calls );
	}

	public function testShouldAcceptTheSameHostWithAnyCaseAndAPath() {
		$this->answer( 200, $this->status_body() );

		$this->assertTrue( $this->client->status( 'https://SERVICE.example.com/prefix/', self::JOB_ID )->is_ok() );
		// The request goes to the configured address, never to the path saved with the job.
		$this->assertSame( 'https://service.example.com/jobs/' . self::JOB_ID, $this->calls[0]['url'] );
	}

	public function testShouldBuildTheUrlFromTheConfiguredAddressWithItsPath() {
		$this->constants['WP_ROCKET_AUTOCONFIG_URL'] = 'https://service.example.com/api/?x=1#frag';
		$this->answer( 200, $this->status_body() );

		$this->assertTrue( $this->client->status( 'https://service.example.com/other', self::JOB_ID )->is_ok() );
		$this->assertSame( 'https://service.example.com/api/jobs/' . self::JOB_ID, $this->calls[0]['url'] );
	}

	public function testShouldNotSplitAMultibyteCharacterWhenCuttingStoredText() {
		$body          = $this->status_body();
		$body['error'] = str_repeat( 'é', 80 );
		$this->answer( 200, $body );

		$error = $this->client->status( self::SERVICE, self::JOB_ID )->data()['error'];

		$this->assertNotFalse( json_encode( $error ) );
		$this->assertLessThanOrEqual( 100, strlen( $error ) );
	}

	public function testALostSendOrAPartialAnswerShouldBeAnUnknownOutcome() {
		foreach ( [ 'cURL error 55: Send failure', 'cURL error 18: transfer closed with outstanding read data remaining' ] as $message ) {
			$error = Mockery::mock( 'WP_Error' );
			$error->shouldReceive( 'get_error_message' )->andReturn( $message );
			$this->response = $error;

			$this->assertSame( ClientResult::TIMEOUT, $this->client->start( 'admin', self::PASSWORD )->kind() );
		}
	}

	public function testShouldRefuseWithAnEmptyLicenseEmailAndAnEmptyJobId() {
		$options = Mockery::mock( Options_Data::class );
		$options->shouldReceive( 'get' )->with( 'consumer_email', '' )->andReturn( '' );
		$options->shouldReceive( 'get' )->with( 'consumer_key', '' )->andReturn( self::KEY );
		$client = new Client( new Config(), $options );

		$this->assertSame( ClientResult::REFUSED, $client->status( self::SERVICE, self::JOB_ID )->kind() );
		$this->assertSame( ClientResult::REFUSED, $this->client->status( self::SERVICE, '' )->kind() );
		$this->assertSame( [], $this->calls );
	}

	public function testShouldEncodeTheJobIdInThePath() {
		$this->answer( 200, $this->status_body() );

		$this->client->status( self::SERVICE, '../x?y=1' );

		$this->assertSame( 'https://service.example.com/jobs/..%2Fx%3Fy%3D1', $this->calls[0]['url'] );
	}

	public function testCancelShouldMapItsAnswers() {
		$this->answer( 202, [ 'cancelRequested' => true ] );
		$this->assertTrue( $this->client->cancel( self::SERVICE, self::JOB_ID )->is_ok() );
		$this->assertSame( 'POST', $this->calls[0]['method'] );
		$this->assertSame( 'https://service.example.com/jobs/' . self::JOB_ID . '/cancel', $this->calls[0]['url'] );
		$this->assertSame( 'owner@example.com', $this->calls[0]['args']['headers']['x-license-email'] );
		// The service only reads JSON: a bodyless POST would reach it as a form and be refused with a 415.
		$this->assertSame( 'application/json', $this->calls[0]['args']['headers']['Content-Type'] );
		$this->assertSame( '{}', $this->calls[0]['args']['body'] );

		$this->answer( 409, [ 'error' => 'job_finished' ] );
		$this->assertSame( ClientResult::FINISHED, $this->client->cancel( self::SERVICE, self::JOB_ID )->kind() );

		$this->answer( 404 );
		$this->assertSame( ClientResult::NOT_FOUND, $this->client->cancel( self::SERVICE, self::JOB_ID )->kind() );
	}

	public function testJobShouldReturnTheDecodedAnswerWithItsOwnLimitAndTimeout() {
		$body = $this->status_body();
		$this->answer( 200, $body );

		$result = $this->client->job( self::SERVICE, self::JOB_ID );

		$this->assertTrue( $result->is_ok() );
		$this->assertSame( $body, $result->data() );
		$this->assertSame( 2097152, $this->calls[0]['args']['limit_response_size'] );
		$this->assertSame( 10, $this->calls[0]['args']['timeout'] );

		$this->answer( 200, str_repeat( ' ', Client::JOB_LIMIT ) );
		$this->assertSame( ClientResult::TOO_LARGE, $this->client->job( self::SERVICE, self::JOB_ID )->kind() );
	}

	public function testShouldAddTheHostAndPortFiltersOnlyAroundTheCall() {
		$this->answer( 200, $this->status_body() );

		$this->client->status( self::SERVICE, self::JOB_ID );

		$this->assertTrue( $this->filters_seen['host'] );
		$this->assertTrue( $this->filters_seen['port'] );
		$this->assertFalse( has_filter( 'http_request_host_is_external' ) );
		$this->assertFalse( has_filter( 'http_allowed_safe_ports' ) );
	}

	public function testNoPasswordOrKeyShouldAppearInAnyReturnedValue() {
		$leak = 'Bad ' . self::PASSWORD . ' and ' . self::KEY . ' <b>here</b>';

		foreach ( [ 400, 500 ] as $code ) {
			$this->answer( $code, [ 'message' => $leak ] );
			$result = $this->client->start( 'admin', self::PASSWORD );

			$this->assertStringNotContainsString( self::PASSWORD, $result->message() );
			$this->assertStringNotContainsString( self::KEY, $result->message() );
			$this->assertStringNotContainsString( '<b>', $result->message() );
			$this->assertStringContainsString( '[redacted]', $result->message() );
		}

		$error = Mockery::mock( 'WP_Error' );
		$error->shouldReceive( 'get_error_message' )->andReturn( 'failed for ' . self::PASSWORD );
		$this->response = $error;
		$this->assertStringNotContainsString( self::PASSWORD, $this->client->start( 'admin', self::PASSWORD )->message() );
	}
}
