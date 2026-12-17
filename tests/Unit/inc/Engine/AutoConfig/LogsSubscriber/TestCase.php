<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\LogsSubscriber;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Engine\AutoConfig\LogsPage;
use WP_Rocket\Engine\AutoConfig\LogsSubscriber;
use WP_Rocket\Tests\Unit\TestCase as UnitTestCase;

/**
 * Shared setup of the tests covering \WP_Rocket\Engine\AutoConfig\LogsSubscriber.
 */
abstract class TestCase extends UnitTestCase {
	protected $page;
	protected $subscriber;

	public function set_up() {
		parent::set_up();

		Functions\when( '__' )->returnArg();

		$this->page       = Mockery::mock( LogsPage::class );
		$this->subscriber = new LogsSubscriber( $this->page );
	}
}
