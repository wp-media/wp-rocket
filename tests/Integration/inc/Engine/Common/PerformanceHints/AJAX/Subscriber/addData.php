<?php

namespace WP_Rocket\Tests\Integration\inc\Engine\Common\PerformanceHints\AJAX\Subscriber;

use WP_Rocket\Tests\Integration\AjaxTestCase;

/**
 * Test class covering WP_Rocket\Engine\Common\PerformanceHints\AJAX\Subscriber::add_data
 *
 * Uses the ATF table the bootstrap keeps for this group: installing it here would leak its
 * "exists" filter into the hook snapshot and later test classes.
 *
 * @group PerformanceHints
 */
class Test_AddData extends AjaxTestCase {
	private $allowed;

	public function set_up() {
		parent::set_up();

		$this->action = 'rocket_beacon';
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
		$_POST['rocket_beacon_nonce'] = wp_create_nonce( 'rocket_beacon' );
		$_POST['action']           = 'rocket_beacon';
		$_POST['url']              = $config['url'];
		$_POST['is_mobile']        = $config['is_mobile'];
		$_POST['images']           = $config['images'];
		$_POST['status']           = $config['status'] ?? 'success';

		if ( isset( $config['results'] ) ) {
			$_POST['results'] = wp_slash( $config['results'] );
		}

		$this->allowed = $config['filter'];

		add_filter( 'rocket_above_the_fold_optimization', [ $this, 'set_allowed' ] );

		$result = $this->callAjaxAction();

		if ( isset( $expected['error'] ) ) {
			global $wpdb;

			$this->assertFalse( $result->success );
			$this->assertSame( $expected['error'], $result->data );
			// No feature stored a row for that URL.
			$this->assertSame( 0, (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}wpr_above_the_fold WHERE url = %s", untrailingslashit( $config['url'] ) ) ) );

			return;
		}

		if ( isset( $expected['stored'] ) ) {
			global $wpdb;

			$row = $wpdb->get_row( $wpdb->prepare( "SELECT lcp, viewport FROM {$wpdb->prefix}wpr_above_the_fold WHERE url = %s AND is_mobile = 0", untrailingslashit( $config['url'] ) ) );

			$this->assertTrue( $result->success );
			$this->assertSame( $expected['stored'], [ 'lcp' => $row->lcp, 'viewport' => $row->viewport ] );

			return;
		}

		if ( ! $expected['result'] ) {
			$this->assertSame( $expected['message'], $result->data->lcp );
		}
		else {
			$this->assertSame( $expected['result'], $result->success );
		}
	}

	public function set_allowed() {
		return $this->allowed;
	}
}
