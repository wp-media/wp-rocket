<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\LogAction;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Admin\Options_Data;
use WP_Rocket\Engine\AutoConfig\Client;
use WP_Rocket\Engine\AutoConfig\ClientResult;
use WP_Rocket\Engine\AutoConfig\JobStore;
use WP_Rocket\Engine\AutoConfig\LogAction;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\LogAction
 *
 * @covers \WP_Rocket\Engine\AutoConfig\LogAction
 * @uses   \WP_Rocket\Engine\AutoConfig\LogScrubber
 * @uses   \WP_Rocket\Engine\AutoConfig\ClientResult
 * @uses   \WP_Rocket\Engine\AutoConfig\JobStore::is_valid_id
 * @uses   \WP_Rocket\Engine\AutoConfig\JobPresenter::state_label
 *
 * @group AutoConfig
 */
class TestBuild extends TestCase {
	const JOB_ID  = 'CONFIG--01HZX0000000000000000000AA';
	const SERVICE = 'https://service.example.com';
	const KEY     = 'ab/c"d12';

	private $store;
	private $client;
	private $options;
	private $action;

	public function set_up() {
		parent::set_up();

		Functions\when( '__' )->returnArg();
		Functions\when( 'wp_date' )->justReturn( '2026-01-01 10:00:00 UTC' );
		Functions\when( 'wp_json_encode' )->alias(
			function ( $data, $flags = 0 ) {
				return json_encode( $data, $flags ); // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode
			}
		);

		$this->store   = Mockery::mock( JobStore::class );
		$this->client  = Mockery::mock( Client::class );
		$this->options = Mockery::mock( Options_Data::class );
		$this->options->shouldReceive( 'get' )->with( 'consumer_key', '' )->andReturn( ' ' . self::KEY . ' ' )->byDefault();
		$this->options->shouldReceive( 'get' )->with( 'consumer_email', '' )->andReturn( 'owner@example.com' )->byDefault();
		$this->action = new LogAction( $this->store, $this->client, $this->options );
	}

	private function kept_job(): array {
		return [
			'id'          => self::JOB_ID,
			'service_url' => self::SERVICE,
			'started'     => 1000,
			'state'       => 'final',
		];
	}

	public function testShouldRefuseAnIdThatDoesNotMatchThePatternWithoutAskingAnyone() {
		$this->store->shouldReceive( 'get' )->never();
		$this->client->shouldReceive( 'job' )->never();

		foreach ( [ '', 'CONFIG--short', 'config--01HZX0000000000000000000AA', self::JOB_ID . "\n", '../' . self::JOB_ID ] as $id ) {
			$answer = $this->action->build( $id );

			$this->assertSame( 400, $answer['status'], $id );
			$this->assertSame( 'This is not a valid job id.', $answer['body'], $id );
		}
	}

	public function testShouldAnswer400AndCallNothingWhenTheLicenseEmailIsEmpty() {
		$this->options->shouldReceive( 'get' )->with( 'consumer_email', '' )->andReturn( '  ' );
		$this->store->shouldReceive( 'get' )->once()->with( self::JOB_ID )->andReturn( $this->kept_job() );
		$this->client->shouldReceive( 'job' )->never();

		$this->assertSame(
			[
				'status' => 400,
				'body'   => 'The WP Rocket license email is empty, so the service cannot tell whose job this is.',
			],
			$this->action->build( self::JOB_ID )
		);
	}

	public function testShouldRefuseAJobThatIsNotKept() {
		$this->store->shouldReceive( 'get' )->once()->with( self::JOB_ID )->andReturn( null );
		$this->client->shouldReceive( 'job' )->never();

		$this->assertSame(
			[
				'status' => 404,
				'body'   => 'This job is not in the list of this site.',
			],
			$this->action->build( self::JOB_ID )
		);
	}

	public function testShouldShowTheJobAndTheScrubbedAnswer() {
		$this->store->shouldReceive( 'get' )->once()->with( self::JOB_ID )->andReturn( $this->kept_job() );
		$this->client->shouldReceive( 'job' )->once()->with( self::SERVICE, self::JOB_ID )->andReturn(
			new ClientResult(
				ClientResult::OK,
				[
					'data' => [
						'state'           => 'succeeded',
						'log'             => 'key ' . self::KEY,
						self::KEY         => 'x',
					],
				]
			)
		);

		$answer = $this->action->build( self::JOB_ID );

		$this->assertSame( 200, $answer['status'] );
		$this->assertSame(
			"Job: CONFIG--01HZX0000000000000000000AA\nStarted: 2026-01-01 10:00:00 UTC\nState: Finished\n\n"
			. json_encode( [ 'state' => 'succeeded', 'log' => 'key [redacted]', '[redacted]' => 'x' ], JSON_PRETTY_PRINT ), // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode
			$answer['body']
		);
		$this->assertStringNotContainsString( self::KEY, $answer['body'] );
	}

	public function failureProvider() {
		return [
			'not found' => [ ClientResult::NOT_FOUND, 404, 'The service no longer has this job, or the license email changed (404).' ],
			'too large' => [ ClientResult::TOO_LARGE, 413, 'The log is too large to show here; read it with the API.' ],
			'timeout'   => [ ClientResult::TIMEOUT, 504, 'from client' ],
			'refused'   => [ ClientResult::REFUSED, 502, 'from client' ],
			'invalid'   => [ ClientResult::INVALID, 502, 'from client' ],
			'busy'      => [ ClientResult::BUSY, 502, 'from client' ],
		];
	}

	public function testTheUnreachableServiceShouldGetAFixedTextWithoutHostOrPort() {
		$this->store->shouldReceive( 'get' )->once()->andReturn( $this->kept_job() );
		$this->client->shouldReceive( 'job' )->once()->andReturn(
			new ClientResult( ClientResult::ERROR, [ 'message' => 'The service could not be reached: Failed to connect to localhost port 8444' ] )
		);

		$this->assertSame(
			[
				'status' => 502,
				'body'   => 'The service could not be reached.',
			],
			$this->action->build( self::JOB_ID )
		);
	}

	public function testAnUnexpectedServiceStatusShouldKeepTheClientMessage() {
		$this->store->shouldReceive( 'get' )->once()->andReturn( $this->kept_job() );
		$this->client->shouldReceive( 'job' )->once()->andReturn(
			new ClientResult( ClientResult::ERROR, [ 'http_status' => 500, 'message' => 'from client' ] )
		);

		$this->assertSame( 'from client', $this->action->build( self::JOB_ID )['body'] );
	}

	/**
	 * @dataProvider failureProvider
	 */
	public function testShouldGiveItsOwnPlainTextForEachFailure( $kind, $status, $body ) {
		$this->store->shouldReceive( 'get' )->once()->andReturn( $this->kept_job() );
		$this->client->shouldReceive( 'job' )->once()->andReturn( new ClientResult( $kind, [ 'message' => 'from client' ] ) );

		$this->assertSame(
			[
				'status' => $status,
				'body'   => $body,
			],
			$this->action->build( self::JOB_ID )
		);
	}

	public function testShouldGiveReadableTextsForAnExpiredLinkAndAForbiddenUser() {
		$this->assertSame( 403, $this->action->expired()['status'] );
		$this->assertSame( 'This link has expired. Open the log again from the WP Rocket dashboard.', $this->action->expired()['body'] );
		$this->assertSame( 403, $this->action->forbidden()['status'] );
		$this->assertSame( 'You are not allowed to do this.', $this->action->forbidden()['body'] );
	}
}
