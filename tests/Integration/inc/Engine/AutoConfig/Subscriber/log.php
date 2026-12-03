<?php

namespace WP_Rocket\Tests\Integration\inc\Engine\AutoConfig\Subscriber;

use Mockery;
use WP_Rocket\Admin\Options_Data;
use WP_Rocket\Engine\AutoConfig\Actions;
use WP_Rocket\Engine\AutoConfig\Client;
use WP_Rocket\Engine\AutoConfig\Config;
use WP_Rocket\Engine\AutoConfig\JobPresenter;
use WP_Rocket\Engine\AutoConfig\JobStore;
use WP_Rocket\Engine\AutoConfig\LogAction;
use WP_Rocket\Engine\AutoConfig\Subscriber;
use WP_Rocket\Tests\Integration\AjaxTestCase;
use WP_Rocket\Tests\Integration\IsolateHookTrait;

/**
 * @covers \WP_Rocket\Engine\AutoConfig\Subscriber::ajax_log
 * @covers \WP_Rocket\Engine\AutoConfig\LogAction
 * @uses   \WP_Rocket\Engine\AutoConfig\Client
 * @uses   \WP_Rocket\Engine\AutoConfig\ClientResult
 * @uses   \WP_Rocket\Engine\AutoConfig\JobPresenter
 * @uses   \WP_Rocket\Engine\AutoConfig\JobStore
 * @uses   \WP_Rocket\Engine\AutoConfig\LogScrubber
 *
 * @group  AdminOnly
 * @group  AutoConfig
 */
class LogTest extends AjaxTestCase {
	use IsolateHookTrait;

	const JOB_ID  = 'CONFIG--01HZX0000000000000000000AA';
	const SERVICE = 'https://service.example.com';
	const URL     = 'https://service.example.com/jobs/CONFIG--01HZX0000000000000000000AA';
	const KEY     = 'ab/c"d12';
	const EMAIL   = 'owner@example.com';

	private $service_config;

	public function set_up() {
		parent::set_up();

		$this->clear_jobs();

		// Other plugin code on admin_init (the upgrader, license checks) makes requests and needs tables this test does not set up.
		$this->unregisterAllCallbacks( 'admin_init' );
	}

	public function tear_down() {
		$this->restoreWpHook( 'admin_init' );
		$this->restoreWpHook( 'wp_ajax_rocket_auto_config_log' );

		$this->clear_jobs();
		$_GET     = [];
		$_REQUEST = [];

		parent::tear_down();
	}

	/**
	 * Registers the log action with a service address and license that sit outside this feature: the address constant
	 * cannot be defined per test and the license comes from the saved settings.
	 *
	 * @param string $email License email.
	 */
	private function use_service( string $email = self::EMAIL ) {
		$this->service_config = Mockery::mock( Config::class );
		$this->service_config->shouldReceive( 'get_url' )->andReturn( self::SERVICE );
		$this->service_config->shouldReceive( 'allow_host' )->andReturnArg( 0 );
		$this->service_config->shouldReceive( 'allow_port' )->andReturnArg( 0 );

		// A license set in the environment (WP_ROCKET_EMAIL / WP_ROCKET_KEY) wins over the options object: the pre-filters win over both.
		add_filter(
			'pre_get_rocket_option_consumer_email',
			function () use ( $email ) {
				return $email;
			}
		);
		add_filter(
			'pre_get_rocket_option_consumer_key',
			function () {
				return self::KEY;
			}
		);

		$options    = new Options_Data(
			[
				'consumer_email' => $email,
				'consumer_key'   => self::KEY,
			]
		);
		// Under the CLI runner the headers are always "sent", so the real subscriber would escape the text: pretend the plain text headers went out.
		$subscriber = Mockery::mock(
			Subscriber::class,
			[
				Mockery::mock( Actions::class ),
				new LogAction( new JobStore(), new Client( $this->service_config, $options ), $options ),
			]
		)->makePartial()->shouldAllowMockingProtectedMethods();
		$subscriber->shouldReceive( 'send_text_headers' )->andReturn( true );

		$this->unregisterAllCallbacks( 'wp_ajax_rocket_auto_config_log' );
		add_action( 'wp_ajax_rocket_auto_config_log', [ $subscriber, 'ajax_log' ] );
	}

	private function stored_job( string $service_url = self::SERVICE ) {
		$this->store_jobs(
			[
				[
					'id'          => self::JOB_ID,
					'user_id'     => 1,
					'service_url' => $service_url,
					'started'     => 1000,
					'state'       => JobStore::FINAL,
					'step'        => '',
					'error'       => '',
					'summary'     => null,
				],
			]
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

	/**
	 * Opens the log as the current user and returns the text the browser receives.
	 */
	private function open_log( string $job = self::JOB_ID, ?string $nonce = null ): string {
		$nonce        = $nonce ?? wp_create_nonce( 'rocket_auto_config_log' );
		$_GET         = [
			'action'      => 'rocket_auto_config_log',
			'job'         => $job,
			'_ajax_nonce' => $nonce,
		];
		$_REQUEST     = $_GET;
		$this->action = 'rocket_auto_config_log';

		// The test case appends every answer to the last one: start each call clean.
		$this->_last_response = '';

		try {
			$this->_handleAjax( 'rocket_auto_config_log' );
		} catch ( \WPAjaxDieStopException | \WPAjaxDieContinueException $exception ) {
			// The message is what wp_die() was given: the exact body of the page, with no trailing 0.
			return $exception->getMessage();
		}

		$this->fail( 'The request should have ended.' );
	}

	private function as_administrator() {
		self::setAdminCap();
		$this->_setRole( 'administrator' );
	}

	public function testCallbackIsRegistered() {
		$this->assertTrue( (bool) has_action( 'wp_ajax_rocket_auto_config_log' ) );
	}

	public function testShouldRefuseAUserWithoutTheCapabilityAndAskTheServiceNothing() {
		$this->use_service();
		$this->stored_job();
		$this->_setRole( 'editor' );

		$this->assertSame( 'You are not allowed to do this.', $this->open_log() );
	}

	public function testAnExpiredOrInvalidNonceShouldGiveAReadableTextNotABareMinusOne() {
		$this->use_service();
		$this->stored_job();
		$this->as_administrator();

		$this->assertSame( 'This link has expired. Open the log again from the WP Rocket dashboard.', $this->open_log( self::JOB_ID, 'invalid' ) );
	}

	public function testTheLogShouldNotAcceptTheNonceOfTheOtherActions() {
		$this->use_service();
		$this->stored_job();
		$this->as_administrator();

		$this->assertSame( 'This link has expired. Open the log again from the WP Rocket dashboard.', $this->open_log( self::JOB_ID, wp_create_nonce( 'rocket-ajax' ) ) );
	}

	public function testTheLogAddressOfTheDashboardShouldBeAccepted() {
		$this->use_service();
		$this->stored_job();
		$this->as_administrator();
		$this->config['http'] = [ self::URL => $this->service_answer( '{"state":"succeeded"}' ) ];

		$query = [];
		parse_str( (string) wp_parse_url( JobPresenter::log_url( self::JOB_ID ), PHP_URL_QUERY ), $query );

		$body = $this->open_log( $query['job'], $query['_ajax_nonce'] );

		$this->assertStringStartsWith( "Job: CONFIG--01HZX0000000000000000000AA\nStarted: ", $body );
	}

	public function testShouldShowTheJobAndThePrettyPrintedAnswerAsExactPlainText() {
		$this->use_service();
		$this->stored_job();
		$this->as_administrator();
		$this->config['http'] = [ self::URL => $this->service_answer( '{"state":"succeeded","steps":["a","b"]}' ) ];

		$body = $this->open_log();

		$this->assertSame(
			"Job: CONFIG--01HZX0000000000000000000AA\nStarted: " . wp_date( 'Y-m-d H:i:s T', 1000 ) . "\nState: Finished\n\n"
			. wp_json_encode( [ 'state' => 'succeeded', 'steps' => [ 'a', 'b' ] ], JSON_PRETTY_PRINT ),
			$body
		);

		$requests = $this->get_http_requests( self::URL );

		$this->assertCount( 1, $requests );
		$this->assertSame( 'GET', $requests[0]['args']['method'] );
		$this->assertSame( self::EMAIL, $requests[0]['args']['headers']['x-license-email'] );
	}

	public function testTheLicenseKeyShouldBeAbsentFromTheOutputInValuesAndKeys() {
		$this->use_service();
		$this->stored_job();
		$this->as_administrator();
		$answer = [
			'log'      => 'sent key ' . self::KEY . ' to the site',
			self::KEY  => 'as a key',
			'nested'   => [ 'a' . self::KEY => [ 'b' => self::KEY ] ],
			'password' => 'not-returned-by-the-service',
		];
		$this->config['http'] = [ self::URL => $this->service_answer( wp_json_encode( $answer ) ) ];

		$body = $this->open_log();

		$this->assertStringContainsString( 'sent key [redacted] to the site', $body );
		$this->assertStringNotContainsString( self::KEY, $body );
		$this->assertStringNotContainsString( 'ab\/c', $body );
		$this->assertStringNotContainsString( 'ab/c', $body );
	}

	public function testKeysThatCollapseShouldBeSuffixedAndKeepEveryValue() {
		$this->use_service();
		$this->stored_job();
		$this->as_administrator();
		$this->config['http'] = [
			self::URL => $this->service_answer( wp_json_encode( [ self::KEY => 'one', 'x' . self::KEY => 'two', 'x[redacted]' => 'three' ] ) ),
		];

		$body = $this->open_log();
		$data = json_decode( substr( $body, (int) strpos( $body, '{' ) ), true );

		$this->assertSame( [ '[redacted]' => 'one', 'x[redacted]' => 'two', 'x[redacted]#2' => 'three' ], $data );
	}

	public function testAnAnswerJustBelowTheLimitShouldBeShownAndOneAtTheLimitRefused() {
		$this->use_service();
		$this->stored_job();
		$this->as_administrator();
		$limit = Client::JOB_LIMIT;

		// The JSON wrapper {"log":"..."} takes 10 bytes.
		$this->config['http'] = [ self::URL => $this->service_answer( '{"log":"' . str_repeat( 'a', $limit - 11 ) . '"}' ) ];
		$below                = $this->open_log();

		$this->assertStringStartsWith( 'Job: ', $below );
		$this->assertStringContainsString( str_repeat( 'a', 1000 ), $below );

		$this->config['http'] = [ self::URL => $this->service_answer( '{"log":"' . str_repeat( 'a', $limit - 10 ) . '"}' ) ];

		$this->assertSame( 'The log is too large to show here; read it with the API.', $this->open_log() );
	}

	public function testShouldSayTheServiceNoLongerKnowsTheJobOrTheEmailChangedOn404() {
		$this->use_service();
		$this->stored_job();
		$this->as_administrator();
		$this->config['http'] = [ self::URL => $this->service_answer( '{"message":"not found"}', 404 ) ];

		$this->assertSame( 'The service no longer has this job, or the license email changed (404).', $this->open_log() );
	}

	public function testShouldSayTheLicenseEmailIsEmptyAndCallNothing() {
		$this->use_service( '' );
		$this->stored_job();
		$this->as_administrator();

		$this->assertSame( 'The WP Rocket license email is empty, so the service cannot tell whose job this is.', $this->open_log() );
		$this->assertSame( [], $this->get_http_requests() );
	}

	public function testShouldSayTheServiceCannotBeReached() {
		$this->use_service();
		$this->stored_job();
		$this->as_administrator();
		$this->config['http'] = [ self::URL => new \WP_Error( 'http_request_failed', 'Could not resolve host: service.example.com' ) ];

		$body = $this->open_log();

		$this->assertSame( 'The service could not be reached.', $body );
		$this->assertStringNotContainsString( 'service.example.com', $body );
	}

	public function testShouldSayTheServiceDidNotAnswerInTimeOnATimeout() {
		$this->use_service();
		$this->stored_job();
		$this->as_administrator();
		$this->config['http'] = [ self::URL => new \WP_Error( 'http_request_failed', 'cURL error 28: Operation timed out after 10001 milliseconds' ) ];

		$this->assertSame( 'The service did not answer in time or the connection dropped. The outcome is unknown.', $this->open_log() );
	}

	public function testShouldRefuseASavedAddressThatNoLongerMatchesTheConfiguredOneAndCallNothing() {
		$this->use_service();
		$this->stored_job( 'https://other.example.org' );
		$this->as_administrator();

		$this->assertSame( 'The service address saved with this job no longer matches the configured one, so nothing was sent.', $this->open_log() );
		$this->assertSame( [], $this->get_http_requests() );
	}

	public function jobIdProvider() {
		return [
			'empty'              => [ '' ],
			'wrong prefix'       => [ 'job--01HZX0000000000000000000AA' ],
			'too short'          => [ 'CONFIG--01HZX' ],
			'forbidden letters'  => [ 'CONFIG--01HZX0000000000000000000UU' ],
			'path traversal'     => [ '../CONFIG--01HZX0000000000000000000AA' ],
			'trailing character' => [ 'CONFIG--01HZX0000000000000000000AA/' ],
		];
	}

	/**
	 * @dataProvider jobIdProvider
	 */
	public function testShouldRefuseAJobIdThatDoesNotMatchThePatternAndCallNothing( $job ) {
		$this->use_service();
		$this->stored_job();
		$this->as_administrator();

		$this->assertSame( 'This is not a valid job id.', $this->open_log( $job ) );
		$this->assertSame( [], $this->get_http_requests() );
	}

	public function testShouldRefuseAValidJobIdThatIsNotInTheKeptJobsAndCallNothing() {
		$this->use_service();
		$this->stored_job();
		$this->as_administrator();

		$this->assertSame( 'This job is not in the list of this site.', $this->open_log( 'CONFIG--01HZX0000000000000000000BB' ) );
		$this->assertSame( [], $this->get_http_requests() );
	}

	// The plugin option functions are discouraged in plugin code; here they read and write what the code under test saved. One targeted ignore each.

	private function store_jobs( array $jobs ) {
		update_option( JobStore::OPTION, $jobs, false ); // @phpstan-ignore custom.rules.discourageOptionUsage
	}

	private function clear_jobs() {
		delete_option( JobStore::OPTION ); // @phpstan-ignore custom.rules.discourageOptionUsage
		delete_option( JobStore::LOCK ); // @phpstan-ignore custom.rules.discourageOptionUsage
	}
}
