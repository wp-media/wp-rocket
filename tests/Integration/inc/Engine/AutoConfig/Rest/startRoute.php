<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Integration\inc\Engine\AutoConfig\Rest;

/**
 * Test class covering the jobs route of \WP_Rocket\Engine\AutoConfig\Rest::start
 *
 * @uses \WP_Rocket\Engine\AutoConfig\Actions
 * @uses \WP_Rocket\Engine\AutoConfig\Config
 * @uses \WP_Rocket\Engine\AutoConfig\Credentials
 * @uses \WP_Rocket\Engine\AutoConfig\JobStore
 *
 * @group AutoConfig
 */
class Test_StartRoute extends TestCase {
	public function tear_down() {
		remove_filter( 'wp_is_application_passwords_available', '__return_false' );

		parent::tear_down();
	}

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		if ( $config['unavailable'] ) {
			// Application passwords off makes the feature unavailable whatever the environment of the run.
			add_filter( 'wp_is_application_passwords_available', '__return_false' );
		}

		$response = $this->dispatch( 'POST', '/jobs', $config['params'] );
		$data     = $response->get_data();

		$this->assertSame( $expected['status'], $response->get_status() );
		$this->assertSame( $expected['code'], $data['code'] );

		if ( isset( $expected['success'] ) ) {
			$this->assertSame( $expected['success'], $data['success'] );
			$this->assertNotSame( '', $data['message'] );
		}

		$this->assertFalse( $this->stored_jobs() );
		$this->assertNull( $this->lock_row() );
	}
}
