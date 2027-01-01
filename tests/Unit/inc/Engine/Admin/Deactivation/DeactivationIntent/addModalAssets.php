<?php

namespace WP_Rocket\Tests\Unit\inc\Engine\Admin\Deactivation\DeactivationIntent;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Tests\Unit\TestCase;
use WP_Rocket\Engine\Admin\Deactivation\DeactivationIntent;

/**
 * Test class covering \WP_Rocket\Engine\Admin\Deactivation\DeactivationIntent::add_modal_assets
 * @group  DeactivationIntent
 */
class Test_AddModalAssets extends TestCase {
	private $deactivation;
	private $options;
	private $options_api;

	public function setUp() : void {
		parent::setUp();

		$this->options_api  = Mockery::mock( 'WP_Rocket\Admin\Options' );
		$this->options      = Mockery::mock( 'WP_Rocket\Admin\Options_Data' );
		$this->deactivation = new DeactivationIntent( '', $this->options_api, $this->options );
	}

	/**
	 * The inline script must not fail on a filtered plugins screen, where the
	 * WP Rocket row (and its deactivate link) is not listed (#9447).
	 */
	public function testShouldGuardMissingDeactivateLink() {
		Functions\when( 'get_option' )->justReturn( 0 );
		Functions\when( 'get_transient' )->justReturn( false );

		$inline = '';
		Functions\expect( 'wp_enqueue_style' )->once();
		Functions\expect( 'wp_enqueue_script' )->once();
		Functions\expect( 'wp_add_inline_script' )->once()->andReturnUsing(
			function ( $handle, $script ) use ( &$inline ) {
				$inline = $script;
			}
		);

		$this->deactivation->add_modal_assets( 'plugins.php' );

		$node = trim( (string) shell_exec( 'command -v node' ) );
		if ( '' === $node ) {
			$this->markTestSkipped( 'node is not available' );
		}

		$file = tempnam( sys_get_temp_dir(), 'wpr-modal-' ) . '.js';
		file_put_contents(
			$file,
			"let handler;\n" .
			"global.window = { addEventListener: ( name, cb ) => { handler = cb; } };\n" .
			"global.document = { getElementById: () => null };\n" .
			"global.MicroModal = { init: () => { global.initialized = true; } };\n" .
			$inline . "\n" .
			"handler();\n" .
			"if ( ! global.initialized ) { process.exit( 2 ); }\n"
		);
		$output = [];
		$code   = 0;
		exec( escapeshellarg( $node ) . ' ' . escapeshellarg( $file ) . ' 2>&1', $output, $code );
		unlink( $file );

		$this->assertSame( 0, $code, implode( "\n", $output ) );
	}

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldDoExpected( $config, $expected ) {
		Functions\when( 'get_option' )->justReturn( $config['option'] );
		Functions\when( 'get_transient' )->justReturn( $config['transient'] );

		if ( ! $expected ) {
			Functions\expect( 'wp_enqueue_style' )->never();
			Functions\expect( 'wp_enqueue_script' )->never();
			Functions\expect( 'wp_add_inline_script' )->never();
		} else {
			Functions\expect( 'wp_enqueue_style' )->once();
			Functions\expect( 'wp_enqueue_script' )->once();
			Functions\expect( 'wp_add_inline_script' )->once();
		}

		$this->deactivation->add_modal_assets( $config['hook'] );
	}
}
