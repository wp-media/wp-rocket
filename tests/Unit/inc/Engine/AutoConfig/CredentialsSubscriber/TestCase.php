<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\CredentialsSubscriber;

use Mockery;
use WP_Rocket\Engine\AutoConfig\Credentials;
use WP_Rocket\Engine\AutoConfig\CredentialsSubscriber;
use WP_Rocket\Engine\AutoConfig\Token;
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
	 * Token mock.
	 *
	 * @var \Mockery\MockInterface|Token
	 */
	protected $token;

	/**
	 * Builds the subscriber with mocked collaborators.
	 */
	public function set_up() {
		parent::set_up();

		$this->credentials = Mockery::mock( Credentials::class );
		$this->token       = Mockery::mock( Token::class );
		$this->subscriber  = new CredentialsSubscriber( $this->credentials, $this->token );
	}
}
