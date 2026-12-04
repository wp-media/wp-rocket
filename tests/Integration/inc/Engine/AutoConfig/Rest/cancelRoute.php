<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Integration\inc\Engine\AutoConfig\Rest;

/**
 * Test class covering the job cancel route of \WP_Rocket\Engine\AutoConfig\Rest::cancel
 *
 * @uses \WP_Rocket\Engine\AutoConfig\Actions
 * @uses \WP_Rocket\Engine\AutoConfig\Credentials
 * @uses \WP_Rocket\Engine\AutoConfig\JobStore
 *
 * @group AutoConfig
 */
class Test_CancelRoute extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		if ( null !== $config['state'] ) {
			$this->store_jobs( [ $this->job( $config['state'] ) ] );
		}

		$response = $this->dispatch( 'POST', $this->resolve_path( $config['path'] ) );

		$this->assertSame( $expected['status'], $response->get_status() );
		$this->assertSame( $expected['code'], $response->get_data()['code'] );

		if ( isset( $expected['job_id'] ) ) {
			$this->assertSame( $expected['job_id'], $response->get_data()['job']['id'] );
		}
	}
}
