<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\CredentialsSubscriber;

use Mockery;
use WP_Rocket\Engine\AutoConfig\Credentials;
use WP_Rocket\Engine\AutoConfig\CredentialsSubscriber;
use WP_Rocket\Tests\Unit\TestCase as UnitTestCase;

/**
 * Shared setup of the tests covering \WP_Rocket\Engine\AutoConfig\CredentialsSubscriber.
 */
abstract class TestCase extends UnitTestCase {
	protected $credentials;
	protected $subscriber;

	public function set_up() {
		parent::set_up();

		$this->credentials = Mockery::mock( Credentials::class );
		$this->subscriber  = new CredentialsSubscriber( $this->credentials );
	}
}
