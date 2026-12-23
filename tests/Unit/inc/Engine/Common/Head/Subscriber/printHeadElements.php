<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\Common\Head\Subscriber;

use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use WP_Rocket\Engine\Common\Head\Subscriber;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\Common\Head\Subscriber::print_head_elements
 *
 * @group Head
 */
class Test_PrintHeadElements extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpectedHtml( $config, $expected ) {
		Functions\stubEscapeFunctions();

		Filters\expectApplied( 'rocket_head_items' )
			->once()
			->andReturn( $config['items'] );

		$subscriber = new Subscriber();

		$this->assertSame( $expected, $subscriber->print_head_elements( $config['content'] ) );
	}
}
