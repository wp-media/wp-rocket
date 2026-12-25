<?php

namespace WP_Rocket\Tests\Unit\inc\Engine\Common\PerformanceHints\AJAX\Processor;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Engine\Common\PerformanceHints\AJAX\ControllerInterface;
use WP_Rocket\Engine\Common\PerformanceHints\AJAX\Processor;
use WP_Rocket\Engine\Common\PerformanceHints\FactoryInterface;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\Common\PerformanceHints\AJAX\Processor::check_data
 *
 * @group PerformanceHints
 */
class Test_CheckData extends TestCase {
	protected function tearDown(): void {
		unset( $_POST['url'] );

		parent::tearDown();
	}

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldOnlyProcessPagesOfTheSite( $config, $expected ) {
		if ( ! empty( $config['requires_intl'] ) && ! function_exists( 'idn_to_ascii' ) ) {
			$this->markTestSkipped( 'The intl extension is required to convert internationalized host names.' );
		}

		$this->stubWpParseUrl();
		$this->stubEscapeFunctions();

		Functions\when( 'wp_unslash' )->returnArg();
		Functions\when( 'home_url' )->justReturn( $config['home_url'] ?? 'http://example.org' );
		Functions\when( 'site_url' )->justReturn( $config['site_url'] ?? 'http://example.org' );
		Functions\when( 'get_rocket_i18n_host' )->justReturn( $config['i18n_hosts'] ?? [] );
		Functions\expect( 'check_ajax_referer' )->once()->with( 'rocket_beacon', 'rocket_beacon_nonce' );

		if ( isset( $config['url'] ) ) {
			$_POST['url'] = $config['url'];
		}

		$controller = Mockery::mock( ControllerInterface::class );
		$factory    = Mockery::mock( FactoryInterface::class );
		$factory->shouldReceive( 'get_ajax_controller' )->andReturn( $controller );

		if ( $expected['allowed'] ) {
			$controller->shouldReceive( 'check_data' )->once()->andReturn( [ 'lcp' => 'ok' ] );
			Functions\expect( 'wp_send_json_success' )->once()->with( [ 'lcp' => 'ok' ] );
			Functions\expect( 'wp_send_json_error' )->never();
		} else {
			$controller->shouldReceive( 'check_data' )->never();
			Functions\expect( 'wp_send_json_error' )->once()->with( 'not allowed' );
			Functions\expect( 'wp_send_json_success' )->never();
		}

		( new Processor( [ $factory ] ) )->check_data();
	}
}
