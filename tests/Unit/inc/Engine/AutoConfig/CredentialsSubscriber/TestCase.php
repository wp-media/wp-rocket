<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\CredentialsSubscriber;

use Mockery;
use WP_Rocket\Engine\AutoConfig\Access\AppPassword;
use WP_Rocket\Engine\AutoConfig\Access\PasswordCheck;
use WP_Rocket\Engine\AutoConfig\Credentials;
use WP_Rocket\Engine\AutoConfig\CredentialsSubscriber;
use WP_Rocket\Tests\Unit\TestCase as UnitTestCase;

/**
 * Shared setup of the tests covering \WP_Rocket\Engine\AutoConfig\CredentialsSubscriber.
 */
abstract class TestCase extends UnitTestCase {
	/**
	 * Credentials mock.
	 *
	 * @var \Mockery\MockInterface|Credentials
	 */
	protected $credentials;

	/**
	 * Subscriber under test.
	 *
	 * @var CredentialsSubscriber
	 */
	protected $subscriber;

	/**
	 * Password manager mock.
	 *
	 * @var \Mockery\MockInterface|AppPassword
	 */
	protected $password;

	/**
	 * Password check mock.
	 *
	 * @var \Mockery\MockInterface|PasswordCheck
	 */
	protected $check;

	/**
	 * Builds the subscriber with mocked collaborators.
	 */
	public function set_up() {
		parent::set_up();

		$this->credentials = Mockery::mock( Credentials::class );
		$this->password    = Mockery::mock( AppPassword::class );
		$this->check       = Mockery::mock( PasswordCheck::class );
		$this->subscriber  = new CredentialsSubscriber( $this->credentials, $this->password, $this->check );
	}
}
