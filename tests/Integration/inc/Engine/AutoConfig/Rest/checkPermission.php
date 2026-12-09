<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Integration\inc\Engine\AutoConfig\Rest;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Rest::check_permission through every route
 *
 * @group AutoConfig
 */
class Test_CheckPermission extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldRefuseAndChangeNothing( $config, $expected ) {
		$user_id = 'editor' === $config['user'] ? $this->factory()->user->create( [ 'role' => 'editor' ] ) : 0;

		wp_set_current_user( $user_id );

		$response = $this->dispatch( $config['method'], $this->resolve_path( $config['path'] ), $config['params'] );

		$this->assertSame( $expected['status'], $response->get_status() );
		$this->assertSame( 'rest_forbidden', $response->get_data()['code'] );
		$this->assertFalse( $this->stored_jobs() );
		$this->assertEmpty( get_user_meta( $user_id, 'rocket_auto_config_consent', true ) );
	}
}
