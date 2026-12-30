<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Access\AppPassword;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Access\WpdbDouble;
use WP_Rocket\Engine\AutoConfig\Access\AppPassword;
use WP_Rocket\Engine\AutoConfig\Access\PasswordLock;
use WP_Rocket\Tests\Unit\TestCase as UnitTestCase;

/**
 * Shared setup of the tests covering \WP_Rocket\Engine\AutoConfig\Access\AppPassword.
 *
 * Tests run in a separate process: core's static WP_Application_Passwords is replaced by a mock.
 */
abstract class TestCase extends UnitTestCase {
	const OURS   = '6f3c2d5a-91b4-4e0d-8a57-2c1e9b7d4f36';
	const OTHERS = 'bce5143f-4c09-4737-b5a4-ada947c2e7ec';

	/**
	 * Core's Application Passwords mock.
	 *
	 * @var \Mockery\MockInterface
	 */
	protected $core;

	/**
	 * Lock mock.
	 *
	 * @var \Mockery\MockInterface|PasswordLock
	 */
	protected $lock;

	/**
	 * Manager under test.
	 *
	 * @var AppPassword
	 */
	protected $manager;

	/**
	 * Builds the manager with a lock that runs every callback, and core's class mocked.
	 */
	public function set_up() {
		parent::set_up();

		Mockery::getConfiguration()->setConstantsMap(
			[
				'WP_Application_Passwords' => [ 'USERMETA_KEY_APPLICATION_PASSWORDS' => '_application_passwords' ],
			]
		);

		Functions\when( '__' )->returnArg();
		Functions\when( 'is_wp_error' )->alias(
			static function ( $thing ) {
				return $thing instanceof \WP_Error;
			}
		);
		Functions\when( 'is_multisite' )->justReturn( false );

		$this->core = Mockery::mock( 'alias:WP_Application_Passwords' );
		$this->lock = Mockery::mock( PasswordLock::class );
		$this->lock->shouldReceive( 'run' )->andReturnUsing(
			static function ( $user_id, $callback ) {
				return $callback();
			}
		)->byDefault();

		$this->manager = new AppPassword( $this->lock );
	}

	/**
	 * Mocks the database to find these users.
	 *
	 * @param int[] $user_ids User IDs.
	 */
	protected function findUsers( array $user_ids ) {
		$wpdb           = Mockery::mock( WpdbDouble::class );
		$wpdb->usermeta = 'wp_usermeta';
		$wpdb->shouldReceive( 'esc_like' )->andReturnArg( 0 );
		$wpdb->shouldReceive( 'prepare' )->andReturn( 'SQL' );
		$wpdb->shouldReceive( 'get_col' )->with( 'SQL' )->andReturn( array_map( 'strval', $user_ids ) );
		$GLOBALS['wpdb'] = $wpdb;
	}

	/**
	 * Builds a password item of core.
	 *
	 * @param string $uuid   Uuid.
	 * @param string $app_id Application ID.
	 * @param int    $age    Seconds since its creation.
	 *
	 * @return array
	 */
	protected function item( string $uuid, string $app_id, int $age ): array {
		return [
			'uuid'    => $uuid,
			'app_id'  => $app_id,
			'name'    => 'Name',
			'created' => time() - $age,
		];
	}
}
