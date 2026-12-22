<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\RestoreSubscriber;

use Mockery;
use WP_Rocket\Engine\AutoConfig\Actions;
use WP_Rocket\Engine\AutoConfig\RestoreSubscriber;
use WP_Rocket\Tests\Unit\TestCase as UnitTestCase;

/**
 * Shared setup of the tests covering \WP_Rocket\Engine\AutoConfig\RestoreSubscriber.
 *
 * A scenario 'expected' holds the 'calls' of each Actions method, keyed by method.
 */
abstract class TestCase extends UnitTestCase {
	protected $actions;
	protected $subscriber;

	public function set_up() {
		parent::set_up();

		$this->actions    = Mockery::mock( Actions::class );
		$this->subscriber = new RestoreSubscriber( $this->actions );
	}

	/**
	 * Sets how many times each Actions method must be called.
	 *
	 * @param array $calls Calls by method.
	 */
	protected function expectCalls( array $calls ): void {
		foreach ( $calls as $method => $times ) {
			$this->actions->shouldReceive( $method )->times( $times );
		}
	}
}
