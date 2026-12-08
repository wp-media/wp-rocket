<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\DashboardSubscriber;

use Mockery;
use WP_Rocket\Engine\AutoConfig\DashboardBlock;
use WP_Rocket\Engine\AutoConfig\DashboardSubscriber;
use WP_Rocket\Tests\Unit\TestCase as UnitTestCase;

/**
 * Shared setup of the tests covering \WP_Rocket\Engine\AutoConfig\DashboardSubscriber.
 */
abstract class TestCase extends UnitTestCase {
	protected $block;
	protected $subscriber;

	public function set_up() {
		parent::set_up();

		$this->block      = Mockery::mock( DashboardBlock::class );
		$this->subscriber = new DashboardSubscriber( $this->block );
	}
}
