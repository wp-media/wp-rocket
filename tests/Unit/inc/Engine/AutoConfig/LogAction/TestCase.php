<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\LogAction;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Admin\Options_Data;
use WP_Rocket\Engine\AutoConfig\Client;
use WP_Rocket\Engine\AutoConfig\JobStore;
use WP_Rocket\Engine\AutoConfig\LogAction;
use WP_Rocket\Tests\Unit\TestCase as UnitTestCase;

/**
 * Shared setup of the tests covering \WP_Rocket\Engine\AutoConfig\LogAction.
 */
abstract class TestCase extends UnitTestCase {
	const JOB_ID  = 'CONFIG--01HZX0000000000000000000AA';
	const SERVICE = 'https://service.example.com';
	const KEY     = 'ab/c"d12';

	protected $store;
	protected $client;
	protected $options;
	protected $action;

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
}
