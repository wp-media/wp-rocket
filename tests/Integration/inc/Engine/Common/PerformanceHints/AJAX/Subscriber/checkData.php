<?php

namespace WP_Rocket\Tests\Integration\inc\Engine\Common\PerformanceHints\AJAX\Subscriber;

use WP_Rocket\Tests\Integration\AjaxTestCase;

/**
 * Uses the ATF table the bootstrap keeps for this group: installing it here would leak its
 * "exists" filter into the hook snapshot and later test classes.
 *
 * @covers WP_Rocket\Engine\Common\PerformanceHints\AJAX\Subscriber::check_data
 *
 * @group PerformanceHints
 */
class Test_CheckData extends AjaxTestCase {
	private $allowed;

	public function set_up() {
		parent::set_up();

		$this->action = 'rocket_check_beacon';
	}

	/**
	 * $_POST is cleared in parent method
	 *
	 * @return void
	 */
	public function tear_down() {
		remove_filter( 'rocket_above_the_fold_optimization', [ $this, 'set_allowed' ] );

		parent::tear_down();
	}

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$_POST = $config['post'];

		$this->allowed = $config['filter'];

		add_filter( 'rocket_above_the_fold_optimization', [ $this, 'set_allowed' ] );

		if ( ! empty( $config['row'] ) ) {
			self::addLcp( $config['row'] );
		}

		$result = $this->callAjaxAction();

		if ( isset( $expected['error'] ) ) {
			$this->assertFalse( $result->success );
			$this->assertSame( $expected['error'], $result->data );

			return;
		}

		$this->assertSame( $expected['result'], $result->data->lcp );
	}
	public function set_allowed() {
		return $this->allowed;
	}
}
