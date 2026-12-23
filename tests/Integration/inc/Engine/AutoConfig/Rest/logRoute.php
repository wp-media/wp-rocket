<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Integration\inc\Engine\AutoConfig\Rest;

use Mockery;
use WP_Error;
use WP_REST_Request;
use WP_REST_Server;
use WP_Rocket\Admin\Options_Data;
use WP_Rocket\Engine\AutoConfig\Actions;
use WP_Rocket\Engine\AutoConfig\Client;
use WP_Rocket\Engine\AutoConfig\Config;
use WP_Rocket\Engine\AutoConfig\JobStore;
use WP_Rocket\Engine\AutoConfig\LogAction;
use WP_Rocket\Engine\AutoConfig\Rest;
use WP_Rocket\Engine\AutoConfig\SaveAction;
use WP_Rocket\Engine\AutoConfig\RESTSubscriber;
use WP_Rocket\Engine\AutoConfig\Token;
use WPMedia\PHPUnit\Integration\HttpRequestTrait;

/**
 * Test class covering the log route of \WP_Rocket\Engine\AutoConfig\Rest::log and ::serve_text
 *
 * The route is registered on a server of its own, with a controller whose service address comes from a mock: the
 * address constant cannot be defined per test. rest_do_request() does not serve the response, so the text output is
 * checked by applying rest_pre_serve_request as WP_REST_Server::serve_request() does, through the subscriber, with the
 * output buffered.
 *
 * A scenario 'config' can hold: 'job' (the id in the path, the test job by default), 'stored' (false when no job is
 * kept), 'query' (query arguments), 'http' (the 'status' and 'body' (a text or an array to encode) of the service answer, or an 'error' message) and
 * 'headers' (false when the plain text headers cannot be sent). With the text format in 'query', the service log route is
 * the one mocked, and its 'http' can hold the 'content_type' of the answer. The plain text headers are asked once per
 * answer, whatever its status. Its 'expected' holds the 'status' and either the
 * exact 'body', its 'contains' and 'not_contains' parts, or the 'code' of a routing error. '{started}' and '{key}' are
 * replaced by the start time of the job and by the license key.
 *
 * @uses \WP_Rocket\Engine\AutoConfig\Client
 * @uses \WP_Rocket\Engine\AutoConfig\ClientResult
 * @uses \WP_Rocket\Engine\AutoConfig\JobPresenter
 * @uses \WP_Rocket\Engine\AutoConfig\JobStore
 * @uses \WP_Rocket\Engine\AutoConfig\LogAction
 * @uses \WP_Rocket\Engine\AutoConfig\LogScrubber
 * @uses \WP_Rocket\Engine\AutoConfig\RESTSubscriber
 *
 * @group AutoConfig
 */
class Test_LogRoute extends TestCase {
	use HttpRequestTrait;

	const SERVICE = 'https://service.example.com';
	const URL     = 'https://service.example.com/jobs/CONFIG--01HZX0000000000000000000AA';
	const KEY     = 'ab/c"d12';
	const EMAIL   = 'owner@example.com';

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

	/**
	 * Number of times the plain text headers were asked.
	 *
	 * @var int
	 */
	private $text_headers_asked = 0;

	public function set_up() {
		parent::set_up();

		$this->setup_http();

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

		$options = new Options_Data(
			[
				'consumer_email' => self::EMAIL,
				'consumer_key'   => self::KEY,
			]
		);

		// The token comes from wp-rocket.me through the library: this test is about the log, so it is given one.
		$token = Mockery::mock( Token::class );
		$token->shouldReceive( 'for_read' )->andReturn( 'read-token' );

		// The CLI runner has always sent its headers, so a test says whether the plain text headers could be set.
		$this->rest = Mockery::mock(
			Rest::class,
			[
				Mockery::mock( Actions::class ),
				new LogAction( new JobStore(), new Client( $config ), $options, $token ),
				Mockery::mock( SaveAction::class ),
			]
		)->makePartial()->shouldAllowMockingProtectedMethods();
		$this->rest->shouldReceive( 'send_text_headers' )->andReturnUsing(
			function () {
				++$this->text_headers_asked;

				return $this->headers_sent_ok;
			}
		);

		// A server of its own, so the plugin's controller (with the real service address) is not the one reached.
		$this->server              = new WP_REST_Server();
		$GLOBALS['wp_rest_server'] = $this->server;
		// The routes are registered while rest_api_init runs, as core expects, and by this controller only.
		remove_all_actions( 'rest_api_init' );
		add_action( 'rest_api_init', [ $this->rest, 'register_routes' ] );
		do_action( 'rest_api_init', $this->server );

		$subscriber = new RESTSubscriber( $this->rest );
		add_filter( 'rest_pre_serve_request', [ $subscriber, 'serve_text' ], 10, 3 );
	}

	public function tear_down() {
		$GLOBALS['wp_rest_server'] = null;
		$this->tear_down_http();

		parent::tear_down();
	}

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->headers_sent_ok    = $config['headers'] ?? true;
		$this->text_headers_asked = 0;
		$url                      = ( 'text' === ( $config['query']['format'] ?? '' ) ) ? self::URL . '/log?format=text' : self::URL;

		if ( $config['stored'] ?? true ) {
			$this->store_jobs( [ array_merge( $this->job( JobStore::FINAL ), [ 'service_url' => self::SERVICE, 'started' => 1000 ] ) ] );
		}

		$this->config = [ 'http' => $this->mocked_http( $config['http'] ?? null, $url ) ];

		$request = new WP_REST_Request( 'GET', self::BASE . '/jobs/' . ( $config['job'] ?? self::JOB_ID ) . '/log' );
		$request->set_query_params( array_merge( [ '_wpnonce' => wp_create_nonce( 'wp_rest' ) ], $config['query'] ?? [] ) );

		$response = rest_do_request( $request );

		$this->assertSame( $expected['status'], $response->get_status() );

		if ( isset( $expected['code'] ) ) {
			$this->assertSame( $expected['code'], $response->get_data()['code'] );
			$this->assertSame( [], $this->get_http_requests() );

			return;
		}

		$text = $this->placeholders( $response->get_data() );

		if ( isset( $expected['body'] ) ) {
			$this->assertSame( $this->placeholders( $expected['body'] ), $text );
		}

		// Served the way core does it, through the hook of the subscriber.
		ob_start();
		$served = apply_filters( 'rest_pre_serve_request', false, $response, $request, $this->server );
		$output = (string) ob_get_clean();

		$this->assertTrue( $served );
		$this->assertSame( 1, $this->text_headers_asked );
		$this->assertSame( $this->headers_sent_ok ? $text : esc_html( $text ), $output );

		foreach ( $expected['contains'] ?? [] as $part ) {
			$this->assertStringContainsString( $this->placeholders( $part ), $output );
		}

		foreach ( $expected['not_contains'] ?? [] as $part ) {
			$this->assertStringNotContainsString( $this->placeholders( $part ), $output );
		}

		if ( isset( $expected['requests'] ) ) {
			$this->assertCount( $expected['requests'], $this->get_http_requests() );
		}

		if ( ! empty( $expected['sends_token'] ) ) {
			$headers = $this->get_http_requests( $url )[0]['args']['headers'];

			$this->assertSame( 'Bearer read-token', $headers['Authorization'] );
			$this->assertArrayNotHasKey( 'x-license-email', $headers );
		}

		if ( isset( $expected['accept'] ) ) {
			$this->assertSame( $expected['accept'], $this->get_http_requests( $url )[0]['args']['headers']['Accept'] );
		}
	}

	/**
	 * Builds the mocked answer of the service for the job of the test.
	 *
	 * @param array|null $http 'status' and 'body' of the answer, or an 'error' message. Null when no call is expected.
	 * @param string     $url  Address of the call.
	 *
	 * @return array
	 */
	private function mocked_http( $http, string $url ): array {
		if ( null === $http ) {
			return [];
		}

		if ( isset( $http['error'] ) ) {
			return [ $url => new WP_Error( 'http_request_failed', $http['error'] ) ];
		}

		return [
			$url => [
				'headers'  => isset( $http['content_type'] ) ? [ 'content-type' => $http['content_type'] ] : [],
				'body'     => is_array( $http['body'] ) ? wp_json_encode( $this->replace_deep( $http['body'] ) ) : $this->placeholders( $http['body'] ),
				'response' => [
					'code'    => $http['status'],
					'message' => '',
				],
				'cookies'  => [],
			],
		];
	}

	/**
	 * Replaces the placeholders in the keys and values of a fixture array, so the key can be part of a JSON answer.
	 *
	 * @param array $data Data.
	 *
	 * @return array
	 */
	private function replace_deep( array $data ): array {
		$replaced = [];

		foreach ( $data as $key => $value ) {
			$replaced[ $this->placeholders( $key ) ] = is_array( $value ) ? $this->replace_deep( $value ) : $this->placeholders( $value );
		}

		return $replaced;
	}

	/**
	 * Replaces the placeholders of a fixture text.
	 *
	 * @param mixed $text Text, or any other value, left as is.
	 *
	 * @return mixed
	 */
	private function placeholders( $text ) {
		return is_string( $text )
			? str_replace( [ '{started}', '{key}' ], [ wp_date( 'Y-m-d H:i:s T', 1000 ), self::KEY ], $text )
			: $text;
	}
}
