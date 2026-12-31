<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Access\PasswordCheck;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Engine\AutoConfig\Access\AppPassword;
use WP_Rocket\Engine\AutoConfig\Access\PasswordCheck;
use WP_Rocket\Tests\Unit\TestCase as UnitTestCase;

/**
 * Shared setup of the tests covering \WP_Rocket\Engine\AutoConfig\Access\PasswordCheck.
 */
abstract class TestCase extends UnitTestCase {
	/**
	 * Password manager mock.
	 *
	 * @var \Mockery\MockInterface|AppPassword
	 */
	protected $password;

	/**
	 * Check under test.
	 *
	 * @var PasswordCheck
	 */
	protected $check;

	/**
	 * Builds the check with a mocked password manager.
	 */
	public function set_up() {
		parent::set_up();

		Functions\when( '__' )->returnArg();

		$this->password = Mockery::mock( AppPassword::class );
		$this->check    = new PasswordCheck( $this->password );
	}

	/**
	 * Restores the request globals.
	 */
	public function tear_down() {
		unset( $GLOBALS['wp'] );
		$_GET  = [];
		$_POST = [];

		parent::tear_down();
	}
}
