<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Integration\inc\Engine\AutoConfig\Rest;

/**
 * Test class covering the consent route of \WP_Rocket\Engine\AutoConfig\Rest::consent
 *
 * @uses \WP_Rocket\Engine\AutoConfig\Actions
 * @uses \WP_Rocket\Engine\AutoConfig\Credentials
 *
 * @group AutoConfig
 */
class Test_ConsentRoute extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		if ( $config['stored'] ) {
			update_user_meta( get_current_user_id(), 'rocket_auto_config_consent', '1' );
		}

		$response = $this->dispatch( 'POST', '/consent', $config['params'] );

		$this->assertSame( $expected['status'], $response->get_status() );

		if ( isset( $expected['code'] ) ) {
			$this->assertSame( $expected['code'], $response->get_data()['code'] );
		}

		if ( isset( $expected['success'] ) ) {
			$this->assertSame( $expected['success'], $response->get_data()['success'] );
		}

		if ( array_key_exists( 'meta', $expected ) ) {
			$this->assertSame(
				$expected['meta'],
				metadata_exists( 'user', get_current_user_id(), 'rocket_auto_config_consent' ) ? get_user_meta( get_current_user_id(), 'rocket_auto_config_consent', true ) : false
			);
		}
	}
}
