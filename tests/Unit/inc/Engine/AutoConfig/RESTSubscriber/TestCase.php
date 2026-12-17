<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\RESTSubscriber;

use Mockery;
use WP_Rocket\Engine\AutoConfig\Rest;
use WP_Rocket\Engine\AutoConfig\RESTSubscriber;
use WP_Rocket\Tests\Unit\TestCase as UnitTestCase;

/**
 * Shared setup of the tests covering \WP_Rocket\Engine\AutoConfig\RESTSubscriber.
 */
abstract class TestCase extends UnitTestCase {
	protected $rest;
	protected $subscriber;

	public function set_up() {
		parent::set_up();

		$this->rest       = Mockery::mock( Rest::class );
		$this->subscriber = new RESTSubscriber( $this->rest );
	}
}
