<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Credentials;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Engine\AutoConfig\Access\AppPassword;
use WP_Rocket\Engine\AutoConfig\Credentials;
use WP_Rocket\Tests\Unit\TestCase as UnitTestCase;

/**
 * Shared setup of the tests covering \WP_Rocket\Engine\AutoConfig\Credentials.
 */
abstract class TestCase extends UnitTestCase {
	protected $credentials;

	/**
	 * Password manager mock.
	 *
	 * @var \Mockery\MockInterface|AppPassword
	 */
	protected $password;

	public function set_up() {
		parent::set_up();

		Functions\when( '__' )->returnArg();

		$this->password    = Mockery::mock( AppPassword::class );
		$this->credentials = new Credentials( $this->password );
	}
}
