<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Subscriber;

use Mockery;
use WP_Rocket\Engine\AutoConfig\Actions;
use WP_Rocket\Engine\AutoConfig\Subscriber;
use WP_Rocket\Tests\Unit\TestCase as UnitTestCase;

/**
 * Shared setup of the tests covering \WP_Rocket\Engine\AutoConfig\Subscriber.
 */
abstract class TestCase extends UnitTestCase {
	protected $actions;
	protected $subscriber;

	public function set_up() {
		parent::set_up();

		$this->actions    = Mockery::mock( Actions::class );
		$this->subscriber = new Subscriber( $this->actions );
	}
}
