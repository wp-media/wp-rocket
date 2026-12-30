<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Actions;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Engine\AutoConfig\Actions;
use WP_Rocket\Engine\AutoConfig\Client;
use WP_Rocket\Engine\AutoConfig\ClientResult;
use WP_Rocket\Engine\AutoConfig\Config;
use WP_Rocket\Engine\AutoConfig\ContextBuilder;
use WP_Rocket\Engine\AutoConfig\Credentials;
use WP_Rocket\Engine\AutoConfig\JobStore;
use WP_Rocket\Engine\AutoConfig\OptionList;
use WP_Rocket\Engine\AutoConfig\Restorer;
use WP_Rocket\Engine\AutoConfig\Snapshot;
use WP_Rocket\Engine\AutoConfig\TargetSelector;
use WP_Rocket\Engine\AutoConfig\Token;
use WP_Rocket\Tests\Unit\TestCase as UnitTestCase;

/**
 * Shared setup of the tests covering \WP_Rocket\Engine\AutoConfig\Actions.
 *
 * A scenario 'config' holds 'mocks', keyed 'collaborator.method' with the collaborator being
 * config, credentials, client, option_list, selector, store, context, snapshot, restorer or token. By default the
 * token gives READ_TOKEN for reads and the current user is 7, who has consent and a cached start token; users 7 (admin)
 * and 8 (editor) exist. Each mock can hold:
 * - 'with': the arguments the call must receive.
 * - 'record': true to keep the arguments of each call in $this->recorded instead of checking them.
 * - 'times': how many calls are expected, 0 for never.
 * - 'ordered': true when the call must come after the earlier 'ordered' calls of the scenario, whatever the collaborator.
 * - 'return': the value returned; 'returns': the values returned by successive calls; 'throw': message of the exception thrown.
 * A returned ['result' => kind, 'fields' => [...]] becomes a ClientResult, a ['wp_error' => ['code', 'message', 'data']] a WP_Error.
 *
 * A scenario 'expected' holds response fields, a dotted key reaching a nested field, or 'message_contains'.
 */
abstract class TestCase extends UnitTestCase {
	const JOB_ID     = 'CONFIG--01HZX0000000000000000000AA';
	const OTHER      = 'CONFIG--01HZX0000000000000000000BB';
	const SERVICE    = 'https://service.example.com';
	const READ_TOKEN = 'read-token';
	const REF        = '0f8fad5b-d9cb-469f-a165-70867728950e';
	const TARGETS    = [
		[
			'id'  => 'home',
			'url' => 'https://site.example.com/',
		],
		[
			'id'  => 'post',
			'url' => 'https://site.example.com/hello/',
		],
	];

	protected $service_config;
	protected $credentials;
	protected $client;
	protected $store;
	protected $option_list;
	protected $selector;
	protected $context_builder;
	protected $snapshot;
	protected $restorer;
	/**
	 * Token source mock: gives 'read-token' for reads by default.
	 *
	 * @var \Mockery\MockInterface|\WP_Rocket\Engine\AutoConfig\Token
	 */
	protected $token;
	protected $actions;

	/**
	 * Arguments of each call of a mock that holds 'record' => true, in order.
	 *
	 * @var array
	 */
	protected $recorded = [];

	public function set_up() {
		parent::set_up();

		if ( ! defined( 'HOUR_IN_SECONDS' ) ) {
			define( 'HOUR_IN_SECONDS', 3600 );
		}

		if ( ! defined( 'MINUTE_IN_SECONDS' ) ) {
			define( 'MINUTE_IN_SECONDS', 60 );
		}

		Functions\when( '__' )->returnArg();
		Functions\when( '_n' )->alias(
			function ( $single, $plural, $number ) {
				return 1 === $number ? $single : $plural;
			}
		);
		Functions\when( 'wp_parse_url' )->alias( 'parse_url' );
		Functions\when( 'home_url' )->justReturn( 'https://site.example.com' );
		Functions\when( 'wp_generate_uuid4' )->justReturn( self::REF );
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

		$this->service_config  = Mockery::mock( Config::class );
		$this->credentials     = Mockery::mock( Credentials::class );
		$this->client          = Mockery::mock( Client::class );
		$this->store           = Mockery::mock( JobStore::class );
		$this->option_list     = Mockery::mock( OptionList::class );
		$this->selector        = Mockery::mock( TargetSelector::class );
		$this->context_builder = Mockery::mock( ContextBuilder::class );
		$this->snapshot        = Mockery::mock( Snapshot::class );
		$this->restorer        = Mockery::mock( Restorer::class );
		$this->token           = Mockery::mock( Token::class );
		$this->actions         = new Actions( $this->service_config, $this->credentials, $this->client, $this->store, $this->option_list, $this->selector, $this->context_builder, $this->snapshot, $this->restorer, $this->token );

		$this->context_builder->shouldReceive( 'build' )->andReturn( [] )->byDefault();

		Functions\when( 'get_current_user_id' )->justReturn( 7 );
		// Users 7 (admin) and 8 (editor) exist; any other id is a deleted user.
		Functions\when( 'get_userdata' )->alias(
			function ( $id ) {
				$logins = [
					7 => 'admin',
					8 => 'editor',
				];

				if ( ! isset( $logins[ $id ] ) ) {
					return false;
				}

				return (object) [
					'ID'         => $id,
					'user_login' => $logins[ $id ],
				];
			}
		);
		$this->token->shouldReceive( 'for_read' )->with( 7 )->andReturn( self::READ_TOKEN )->byDefault();
		$this->token->shouldReceive( 'for_read' )->with( 7, 'admin' )->andReturn( self::READ_TOKEN )->byDefault();
		$this->token->shouldReceive( 'forget' )->byDefault();
		$this->token->shouldReceive( 'forget_wrap_key' )->byDefault();
		$this->token->shouldReceive( 'has_cached_start' )->andReturn( true )->byDefault();
		$this->credentials->shouldReceive( 'has_consent' )->andReturn( true )->byDefault();

		$this->service_config->shouldReceive( 'is_available' )->andReturn( true )->byDefault();
		$this->service_config->shouldReceive( 'get_url' )->andReturn( self::SERVICE )->byDefault();
		$this->option_list->shouldReceive( 'get_prefill_options' )->andReturn( [ 'lazyload' ] )->byDefault();
		$this->selector->shouldReceive( 'select' )->andReturn( self::TARGETS )->byDefault();
		$this->store->shouldReceive( 'all' )->andReturn( [] )->byDefault();
		$this->store->shouldReceive( 'stale_jobs' )->andReturn( [] )->byDefault();
		$this->store->shouldReceive( 'is_saveable' )->andReturn( false )->byDefault();
		$this->snapshot->shouldReceive( 'take' )->andReturn( true )->byDefault();
		$this->snapshot->shouldReceive( 'exists' )->andReturn( true )->byDefault();
		$this->restorer->shouldReceive( 'clear_leftover' )->andReturn( true )->byDefault();
		$this->restorer->shouldReceive( 'settle' )->andReturn( Restorer::DONE )->byDefault();
		$this->restorer->shouldReceive( 'settle_snapshot' )->andReturn( Restorer::DONE )->byDefault();
		$this->restorer->shouldReceive( 'schedule_at' )->byDefault();
		$this->restorer->shouldReceive( 'discard' )->byDefault();
	}

	/**
	 * Sets the expectations of the collaborators from a scenario 'config'.
	 *
	 * @param array $mocks Mocks keyed 'collaborator.method'.
	 */
	protected function arrange( array $mocks ): void {
		$targets = [
			'config'      => $this->service_config,
			'credentials' => $this->credentials,
			'client'      => $this->client,
			'store'       => $this->store,
			'option_list' => $this->option_list,
			'selector'    => $this->selector,
			'context'     => $this->context_builder,
			'snapshot'    => $this->snapshot,
			'restorer'    => $this->restorer,
			'token'       => $this->token,
		];

		foreach ( $mocks as $call => $mock ) {
			[ $target, $method ] = explode( '.', $call );

			$expectation = $targets[ $target ]->shouldReceive( $method );

			if ( isset( $mock['with'] ) ) {
				$expectation->with( ...$mock['with'] );
			}

			if ( ! empty( $mock['record'] ) ) {
				$expectation->withArgs(
					function ( ...$args ) {
						$this->recorded[] = $args;

						return true;
					}
				);
			}

			if ( isset( $mock['times'] ) ) {
				$expectation->times( $mock['times'] );
			}

			if ( ! empty( $mock['ordered'] ) ) {
				$expectation->globally()->ordered();
			}

			if ( array_key_exists( 'throw', $mock ) ) {
				$expectation->andThrow( new \RuntimeException( $mock['throw'] ) );
			} elseif ( array_key_exists( 'returns', $mock ) ) {
				$expectation->andReturn( ...array_map( [ $this, 'build' ], $mock['returns'] ) );
			} elseif ( array_key_exists( 'return', $mock ) ) {
				$expectation->andReturn( $this->build( $mock['return'] ) );
			}
		}
	}

	/**
	 * Asserts what a scenario 'expected' holds about a response.
	 *
	 * @param array $response Response of the action.
	 * @param array $expected Scenario expected.
	 */
	protected function assertResponse( array $response, array $expected ): void {
		foreach ( $expected as $path => $value ) {
			if ( 'message_contains' === $path ) {
				$this->assertStringContainsString( $value, $response['message'] );
				continue;
			}

			$actual = $response;

			foreach ( explode( '.', (string) $path ) as $segment ) {
				$actual = $actual[ $segment ];
			}

			$this->assertSame( $value, $actual, (string) $path );
		}
	}

	/**
	 * Turns the description of a ClientResult or of a WP_Error into the object.
	 *
	 * @param mixed $value Value of a mock.
	 *
	 * @return mixed
	 */
	private function build( $value ) {
		if ( ! is_array( $value ) ) {
			return $value;
		}

		if ( array_key_exists( 'result', $value ) ) {
			return new ClientResult( $value['result'], $value['fields'] ?? [] );
		}

		if ( array_key_exists( 'wp_error', $value ) ) {
			$error = Mockery::mock( 'WP_Error' );
			$error->shouldReceive( 'get_error_code' )->andReturn( $value['wp_error']['code'] );

			if ( isset( $value['wp_error']['message'] ) ) {
				$error->shouldReceive( 'get_error_message' )->andReturn( $value['wp_error']['message'] );
			}

			$error->shouldReceive( 'get_error_data' )->andReturn( $value['wp_error']['data'] ?? null );

			return $error;
		}

		return $value;
	}
}
