<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Subscriber;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Engine\AutoConfig\Subscriber;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Subscriber::ajax_log
 *
 * A scenario 'config' can hold:
 * - 'capable': false when the user lacks the capability.
 * - 'nonce': false when the nonce of the log link is not valid.
 * - 'job': the value of the job in the address.
 * - 'headers': false when the plain text headers could not be sent, so the text is escaped.
 *
 * Its 'expected' holds the 'answer' of the log action (a method name and its return, or only the 'body' for the build) and the 'wp_die' arguments.
 *
 * @group AutoConfig
 */
class AjaxLog extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		// The CLI runner has always sent its headers, so the real subscriber escapes the text: keep it as is unless the scenario says otherwise.
		Functions\when( 'esc_html' )->alias( 'htmlspecialchars' );

		$subscriber = Mockery::mock( Subscriber::class, [ $this->actions, $this->log ] )->makePartial();
		$subscriber->shouldAllowMockingProtectedMethods();
		$subscriber->shouldReceive( 'send_text_headers' )->andReturn( $config['headers'] ?? true );

		if ( array_key_exists( 'job', $config ) ) {
			$_GET['job'] = $config['job'];
		}

		$method = $expected['log']['method'];
		$this->log->shouldReceive( $method )->once()->with( ...$expected['log']['args'] )->andReturn( $expected['log']['return'] );

		if ( false === ( $config['capable'] ?? true ) ) {
			Functions\expect( 'current_user_can' )->once()->with( 'rocket_manage_options' )->andReturn( false );
			Functions\expect( 'check_ajax_referer' )->never();
		} else {
			Functions\expect( 'current_user_can' )->once()->with( 'rocket_manage_options' )->andReturn( true );
			Functions\expect( 'check_ajax_referer' )->once()->with( 'rocket_auto_config_log', '_ajax_nonce', false )->andReturn( $config['nonce'] ?? 1 );
		}

		if ( 'build' !== $method ) {
			$this->log->shouldReceive( 'build' )->never();
		}

		Functions\expect( 'wp_die' )->once()->with( $expected['wp_die'], '', [ 'response' => $expected['response'] ] );

		$subscriber->ajax_log();

		unset( $_GET['job'] );
	}

	public function testTheTextHeadersShouldBePlainTextWithNosniff() {
		// The constant is known to the analyser: the point of this test is to pin its value.
		$this->assertSame( // @phpstan-ignore method.alreadyNarrowedType
			[ 'Content-Type: text/plain; charset=utf-8', 'X-Content-Type-Options: nosniff' ],
			Subscriber::TEXT_HEADERS
		);
	}
}
