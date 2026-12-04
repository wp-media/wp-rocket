<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Integration\inc\Engine\AutoConfig\Rest;

use Mockery;
use WP_REST_Request;
use WP_REST_Server;
use WP_Rocket\Admin\Options_Data;
use WP_Rocket\Engine\AutoConfig\Actions;
use WP_Rocket\Engine\AutoConfig\Client;
use WP_Rocket\Engine\AutoConfig\Config;
use WP_Rocket\Engine\AutoConfig\JobStore;
use WP_Rocket\Engine\AutoConfig\LogAction;
use WP_Rocket\Engine\AutoConfig\Rest;
use WP_Rocket\Tests\Integration\CapTrait;
use WPMedia\PHPUnit\Integration\HttpRequestTrait;
use WPMedia\PHPUnit\Integration\RESTfulTestCase;

/**
 * Test class covering the log route of \WP_Rocket\Engine\AutoConfig\Rest
 *
 * The route is registered on a server of its own, with a controller whose service address comes from a mock: the
 * address constant cannot be defined per test. rest_do_request() does not run rest_pre_serve_request, so the plain text
 * output is checked by calling the filter of the controller on the dispatched response, with the output buffered.
 *
 * @uses \WP_Rocket\Engine\AutoConfig\Client
 * @uses \WP_Rocket\Engine\AutoConfig\ClientResult
 * @uses \WP_Rocket\Engine\AutoConfig\JobPresenter
 * @uses \WP_Rocket\Engine\AutoConfig\JobStore
 * @uses \WP_Rocket\Engine\AutoConfig\LogAction
 * @uses \WP_Rocket\Engine\AutoConfig\LogScrubber
 *
 * @group AutoConfig
 */
class Test_Log extends RESTfulTestCase {
	use CapTrait;
	use HttpRequestTrait;

	const JOB_ID  = 'CONFIG--01HZX0000000000000000000AA';
	const SERVICE = 'https://service.example.com';
	const URL     = 'https://service.example.com/jobs/CONFIG--01HZX0000000000000000000AA';
	const KEY     = 'ab/c"d12';
	const EMAIL   = 'owner@example.com';

	/**
	 * Fixture of the test: the mocked answers of the service, under 'http'.
	 *
	 * @var array
	 */
	protected $config = [];

	/**
	 * @var Rest
	 */
	private $rest;

	/**
	 * Whether the plain text headers can be set.
	 *
	 * @var bool
	 */
	private $headers_sent_ok = true;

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

		$this->config = [];
		$this->setup_http();
		self::setAdminCap();
		$this->clear_jobs();
		wp_set_current_user( $this->factory()->user->create( [ 'role' => 'administrator' ] ) );

		// A license set in the environment wins over the options object: the pre-filters win over both.
		add_filter(
			'pre_get_rocket_option_consumer_email',
			function () {
				return self::EMAIL;
			}
		);
		add_filter(
			'pre_get_rocket_option_consumer_key',
			function () {
				return self::KEY;
			}
		);

		$config = Mockery::mock( Config::class );
		$config->shouldReceive( 'get_url' )->andReturn( self::SERVICE );
		$config->shouldReceive( 'allow_host' )->andReturnArg( 0 );
		$config->shouldReceive( 'allow_port' )->andReturnArg( 0 );

		$options    = new Options_Data(
			[
				'consumer_email' => self::EMAIL,
				'consumer_key'   => self::KEY,
			]
		);
		// The CLI runner has always sent its headers, so a test says whether the plain text headers could be set.
		$this->rest = Mockery::mock(
			Rest::class,
			[
				Mockery::mock( Actions::class ),
				new LogAction( new JobStore(), new Client( $config, $options ), $options ),
			]
		)->makePartial()->shouldAllowMockingProtectedMethods();
		$this->rest->shouldReceive( 'send_text_headers' )->andReturnUsing(
			function () {
				return $this->headers_sent_ok;
			}
		);

		// A server of its own, so the plugin's controller (with the real service address) is not the one reached.
		$this->server              = new WP_REST_Server();
		$GLOBALS['wp_rest_server'] = $this->server;
		$this->rest->register_routes();
	}

	public function tear_down() {
		$this->clear_jobs();
		wp_set_current_user( 0 );
		$GLOBALS['wp_rest_server'] = null;
		$this->tear_down_http();

		parent::tear_down();
	}

	public function testShouldRefuseALoggedOutVisitorWith401() {
		wp_set_current_user( 0 );
		$this->stored_job();

		$response = $this->get_log();

		$this->assertSame( 401, $response->get_status() );
		$this->assertSame( 'rest_forbidden', $response->get_data()['code'] );
		$this->assertSame( [], $this->get_http_requests() );
	}

	public function testShouldRefuseAUserWithoutTheCapabilityWith403() {
		wp_set_current_user( $this->factory()->user->create( [ 'role' => 'editor' ] ) );
		$this->stored_job();

		$response = $this->get_log();

		$this->assertSame( 403, $response->get_status() );
		$this->assertSame( 'rest_forbidden', $response->get_data()['code'] );
		$this->assertSame( [], $this->get_http_requests() );
	}

	public function testShouldGiveThePlainTextOfTheJobAndPrintItWithPlainTextHeaders() {
		$this->stored_job();
		$this->config['http'] = [ self::URL => $this->service_answer( '{"state":"succeeded","steps":["a","b"]}' ) ];

		$response = $this->get_log();
		$expected = "Job: CONFIG--01HZX0000000000000000000AA\nStarted: " . wp_date( 'Y-m-d H:i:s T', 1000 ) . "\nState: Finished\n\n"
			. wp_json_encode( [ 'state' => 'succeeded', 'steps' => [ 'a', 'b' ] ], JSON_PRETTY_PRINT );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( $expected, $response->get_data() );
		$this->assertSame( $expected, $this->serve( $response ) );
		$this->assertSame( self::EMAIL, $this->get_http_requests( self::URL )[0]['args']['headers']['x-license-email'] );
	}

	public function testTheLicenseKeyShouldBeAbsentFromTheOutput() {
		$this->stored_job();
		$answer               = [
			'log'     => 'sent key ' . self::KEY . ' to the site',
			self::KEY => 'as a key',
		];
		$this->config['http'] = [ self::URL => $this->service_answer( wp_json_encode( $answer ) ) ];

		$body = $this->serve( $this->get_log() );

		$this->assertStringContainsString( 'sent key [redacted] to the site', $body );
		$this->assertStringNotContainsString( self::KEY, $body );
	}

	public function testTheTextShouldBeEscapedWhenThePlainTextHeadersCannotBeSent() {
		$this->stored_job();
		$this->config['http'] = [ self::URL => $this->service_answer( '{"log":"<script>alert(1)</script>"}' ) ];

		$this->headers_sent_ok = false;

		$body = $this->serve( $this->get_log() );

		$this->assertStringContainsString( '&lt;script&gt;', $body );
		$this->assertStringNotContainsString( '<script>', $body );
	}

	public function testShouldAnswer404ForAJobThatIsNotKeptAndCallNothing() {
		$this->stored_job();

		$response = $this->get_log( 'CONFIG--01HZX0000000000000000000BB' );

		$this->assertSame( 404, $response->get_status() );
		$this->assertSame( 'This job is not in the list of this site.', $response->get_data() );
		$this->assertSame( [], $this->get_http_requests() );
	}

	public function testShouldAnswer400ForAJobIdThatDoesNotMatchThePatternAndCallNothing() {
		$this->stored_job();

		$response = $this->get_log( 'not-a-job' );

		$this->assertSame( 400, $response->get_status() );
		$this->assertSame( 'This is not a valid job id.', $response->get_data() );
		$this->assertSame( [], $this->get_http_requests() );
	}

	public function testShouldAnswer404WhenTheServiceNoLongerKnowsTheJob() {
		$this->stored_job();
		$this->config['http'] = [ self::URL => $this->service_answer( '{"message":"not found"}', 404 ) ];

		$response = $this->get_log();

		$this->assertSame( 404, $response->get_status() );
		$this->assertSame( 'The service no longer has this job, or the license email changed (404).', $response->get_data() );
	}

	public function testShouldAnswer502WhenTheServiceCannotBeReached() {
		$this->stored_job();
		$this->config['http'] = [ self::URL => new \WP_Error( 'http_request_failed', 'Could not resolve host: service.example.com' ) ];

		$response = $this->get_log();

		$this->assertSame( 502, $response->get_status() );
		$this->assertSame( 'The service could not be reached.', $response->get_data() );
	}

	/**
	 * Dispatches the log request as a browser navigation does: a GET with the cookie nonce in the address.
	 */
	private function get_log( string $job = self::JOB_ID ) {
		$request = new WP_REST_Request( 'GET', '/wp-rocket/v1/auto-config/jobs/' . $job . '/log' );
		$request->set_query_params( [ '_wpnonce' => wp_create_nonce( 'wp_rest' ) ] );

		return rest_do_request( $request );
	}

	/**
	 * Runs the filter that prints the log, and returns what it printed.
	 */
	private function serve( $response ): string {
		ob_start();
		$served = $this->rest->serve_text( false, $response, new WP_REST_Request( 'GET', '/' ) );
		$output = (string) ob_get_clean();

		$this->assertTrue( $served );

		return $output;
	}

	private function stored_job() {
		update_option( // @phpstan-ignore custom.rules.discourageOptionUsage
			JobStore::OPTION,
			[
				[
					'id'          => self::JOB_ID,
					'user_id'     => 1,
					'service_url' => self::SERVICE,
					'started'     => 1000,
					'state'       => JobStore::FINAL,
					'step'        => '',
					'error'       => '',
					'summary'     => null,
				],
			],
			false
		);
	}

	private function service_answer( $body, int $code = 200 ) {
		return [
			'headers'  => [],
			'body'     => $body,
			'response' => [
				'code'    => $code,
				'message' => '',
			],
			'cookies'  => [],
		];
	}

	private function clear_jobs() {
		delete_option( JobStore::OPTION ); // @phpstan-ignore custom.rules.discourageOptionUsage
		delete_option( JobStore::LOCK ); // @phpstan-ignore custom.rules.discourageOptionUsage
	}
}
