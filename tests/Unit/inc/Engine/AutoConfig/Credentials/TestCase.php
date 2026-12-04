<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Credentials;

use Brain\Monkey\Functions;
use WP_Rocket\Engine\AutoConfig\Credentials;
use WP_Rocket\Tests\Unit\TestCase as UnitTestCase;

/**
 * Shared setup of the tests covering \WP_Rocket\Engine\AutoConfig\Credentials.
 */
abstract class TestCase extends UnitTestCase {
	protected $credentials;

	public function set_up() {
		parent::set_up();

		Functions\when( '__' )->returnArg();

		$this->credentials = new Credentials();
	}
}
