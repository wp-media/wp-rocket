<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Subscriber;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Engine\AutoConfig\Actions;
use WP_Rocket\Engine\AutoConfig\LogAction;
use WP_Rocket\Engine\AutoConfig\Subscriber;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Subscriber
 *
 * @group AutoConfig
 */
class TestAjax extends TestCase {
	private $actions;
	private $log;
	private $subscriber;

	public function set_up() {
		parent::set_up();

		Functions\when( '__' )->returnArg();
		Functions\when( 'wp_unslash' )->alias(
			function ( $value ) {
				// The real function also takes arrays and leaves other values alone.
				return is_string( $value ) ? stripslashes( $value ) : $value;
			}
		);
		Functions\when( 'wp_check_invalid_utf8' )->returnArg();

		$this->actions    = Mockery::mock( Actions::class );
		$this->log        = Mockery::mock( LogAction::class );
		$this->subscriber = new Subscriber( $this->actions, $this->log );
	}

	public function tear_down() {
		$_POST = [];

		parent::tear_down();
	}

	public function actionsProvider() {
		return [
			'consent' => [ 'ajax_consent' ],
			'start'   => [ 'ajax_start' ],
			'status'  => [ 'ajax_status' ],
			'cancel'  => [ 'ajax_cancel' ],
		];
	}

	public function testShouldSubscribeToTheExpectedEvents() {
		$this->assertSame(
			[
				'wp_ajax_rocket_auto_config_consent' => 'ajax_consent',
				'wp_ajax_rocket_auto_config_start'   => 'ajax_start',
				'wp_ajax_rocket_auto_config_status'  => 'ajax_status',
				'wp_ajax_rocket_auto_config_cancel'  => 'ajax_cancel',
				'wp_ajax_rocket_auto_config_log'     => 'ajax_log',
				'load-settings_page_wprocket'        => 'maybe_abandon_stale',
			],
			Subscriber::get_subscribed_events()
		);
	}

	/**
	 * @dataProvider actionsProvider
	 */
	public function testAnInvalidNonceShouldStopBeforeAnythingElse( $method ) {
		Functions\expect( 'check_ajax_referer' )->once()->with( 'rocket-ajax' )->andReturnUsing(
			function () {
				throw new \RuntimeException( 'bad nonce' );
			}
		);
		Functions\expect( 'current_user_can' )->never();
		Functions\expect( 'wp_send_json_success' )->never();
		Functions\expect( 'wp_send_json_error' )->never();
		$this->actions->shouldReceive( 'consent', 'start', 'status', 'cancel' )->never();

		$this->expectException( \RuntimeException::class );

		$this->subscriber->$method();
	}

	/**
	 * @dataProvider actionsProvider
	 */
	public function testAUserWithoutTheCapabilityShouldBeRefusedWith403( $method ) {
		Functions\expect( 'check_ajax_referer' )->once()->with( 'rocket-ajax' );
		Functions\expect( 'current_user_can' )->once()->with( 'rocket_manage_options' )->andReturn( false );
		// The real function ends the request: the stub throws to do the same.
		Functions\expect( 'wp_send_json_error' )->once()->with(
			Mockery::on(
				function ( $data ) {
					return 'forbidden' === $data['code'];
				}
			),
			403
		)->andReturnUsing(
			function () {
				throw new \RuntimeException( 'request ended' );
			}
		);
		Functions\expect( 'wp_send_json_success' )->never();
		$this->actions->shouldReceive( 'consent', 'start', 'status', 'cancel' )->never();

		$this->expectException( \RuntimeException::class );

		$this->subscriber->$method();
	}

	private function allowed(): void {
		Functions\expect( 'check_ajax_referer' )->once()->with( 'rocket-ajax' );
		Functions\expect( 'current_user_can' )->once()->with( 'rocket_manage_options' )->andReturn( true );
		Functions\when( 'get_current_user_id' )->justReturn( 7 );
		Functions\when( 'wp_get_current_user' )->justReturn( (object) [ 'user_login' => 'admin' ] );
	}

	public function testConsentShouldReadTheBox() {
		$this->allowed();
		$_POST['consent'] = '1';
		$this->actions->shouldReceive( 'consent' )->once()->with( 7, true )->andReturn( [ 'success' => true ] );
		Functions\expect( 'wp_send_json_success' )->once()->with( [ 'success' => true ] );

		$this->subscriber->ajax_consent();
	}

	public function testConsentShouldBeWithdrawnWhenTheBoxIsNotTicked() {
		$this->allowed();
		$_POST['consent'] = '0';
		$this->actions->shouldReceive( 'consent' )->once()->with( 7, false )->andReturn( [ 'success' => true ] );
		Functions\expect( 'wp_send_json_success' )->once();

		$this->subscriber->ajax_consent();
	}

	public function testStartShouldPassTheFieldsWithoutChangingThem() {
		$this->allowed();
		$_POST['options'] = "Minify_CSS,\ndelay_js";
		$_POST['pages']   = "\n/caf%C3%A9/\n/a/\n\n";
		// Only the end is trimmed, so a blank first line keeps the line numbers of the messages right.
		$this->actions->shouldReceive( 'start' )->once()->with( 7, 'admin', "Minify_CSS,\ndelay_js", "\n/caf%C3%A9/\n/a/" )->andReturn( [ 'success' => false, 'code' => 'busy' ] );
		Functions\expect( 'wp_send_json_error' )->once()->with( [ 'success' => false, 'code' => 'busy' ] );
		Functions\expect( 'wp_send_json_success' )->never();

		$this->subscriber->ajax_start();
	}

	public function testStartShouldPassEmptyFieldsWhenNothingIsPosted() {
		$this->allowed();
		$this->actions->shouldReceive( 'start' )->once()->with( 7, 'admin', '', '' )->andReturn( [ 'success' => true ] );
		Functions\expect( 'wp_send_json_success' )->once();

		$this->subscriber->ajax_start();
	}

	public function testAFieldThatIsNotATextShouldBeIgnored() {
		$this->allowed();
		$_POST['options'] = [ 'a' ];
		$this->actions->shouldReceive( 'start' )->once()->with( 7, 'admin', '', '' )->andReturn( [ 'success' => true ] );
		Functions\expect( 'wp_send_json_success' )->once();

		$this->subscriber->ajax_start();
	}

	public function testStatusAndCancelShouldPassTheJobId() {
		$this->allowed();
		$_POST['job_id'] = 'CONFIG--01HZX0000000000000000000AA';
		$this->actions->shouldReceive( 'status' )->once()->with( 'CONFIG--01HZX0000000000000000000AA' )->andReturn( [ 'success' => true ] );
		Functions\expect( 'wp_send_json_success' )->once();

		$this->subscriber->ajax_status();
	}

	public function testCancelShouldPassTheJobId() {
		$this->allowed();
		$_POST['job_id'] = 'CONFIG--01HZX0000000000000000000AA';
		$this->actions->shouldReceive( 'cancel' )->once()->with( 'CONFIG--01HZX0000000000000000000AA' )->andReturn( [ 'success' => true ] );
		Functions\expect( 'wp_send_json_success' )->once();

		$this->subscriber->ajax_cancel();
	}

	public function testTheJobRowsOfAnAnswerShouldCarryTheLogAddress() {
		$this->allowed();
		Functions\when( 'admin_url' )->returnArg();
		Functions\when( 'wp_create_nonce' )->justReturn( 'abc123' );
		Functions\when( 'esc_url_raw' )->returnArg();
		Functions\when( 'wp_date' )->justReturn( '2026-01-01 10:00' );
		Functions\when( 'add_query_arg' )->alias(
			function ( $args, $url ) {
				return $url . '?' . http_build_query( $args );
			}
		);
		$job = [ 'id' => 'CONFIG--01HZX0000000000000000000AA', 'started' => 10, 'state' => 'running', 'summary' => null ];
		$no_id = [ 'id' => '', 'started' => 10, 'state' => 'starting', 'summary' => null ];
		$this->actions->shouldReceive( 'status' )->once()->andReturn( [ 'success' => true, 'job' => $job, 'jobs' => [ $job, $no_id ] ] );
		Functions\expect( 'wp_send_json_success' )->once()->with(
			Mockery::on(
				function ( $data ) {
					return false !== strpos( $data['job']['log_url'], 'action=rocket_auto_config_log&job=CONFIG--01HZX0000000000000000000AA' )
						&& $data['jobs'][0]['log_url'] === $data['job']['log_url']
						&& '' === $data['jobs'][1]['log_url'];
				}
			)
		);

		$this->subscriber->ajax_status();
	}

	public function testTheSettingsPageCleanUpShouldNeedTheCapability() {
		Functions\expect( 'current_user_can' )->once()->with( 'rocket_manage_options' )->andReturn( false );
		$this->actions->shouldReceive( 'maybe_abandon_stale' )->never();

		$this->subscriber->maybe_abandon_stale();
	}

	public function testTheSettingsPageCleanUpShouldRunForAnAdministrator() {
		Functions\expect( 'current_user_can' )->once()->with( 'rocket_manage_options' )->andReturn( true );
		$this->actions->shouldReceive( 'maybe_abandon_stale' )->once();

		$this->subscriber->maybe_abandon_stale();
	}

	public function testLogShouldBeRefusedWithoutTheCapabilityAndAskNothing() {
		// The CLI runner has always sent its headers, so the real subscriber escapes the text: keep it as is.
		Functions\when( 'esc_html' )->returnArg();

		Functions\expect( 'current_user_can' )->once()->with( 'rocket_manage_options' )->andReturn( false );
		Functions\expect( 'check_ajax_referer' )->never();
		$this->log->shouldReceive( 'forbidden' )->once()->andReturn( [ 'status' => 403, 'body' => 'no' ] );
		$this->log->shouldReceive( 'build' )->never();
		Functions\expect( 'wp_die' )->once()->with( 'no', '', [ 'response' => 403 ] );

		$this->subscriber->ajax_log();
	}

	public function testLogShouldCheckItsOwnNonceWithoutDyingAndSayTheLinkExpired() {
		// The CLI runner has always sent its headers, so the real subscriber escapes the text: keep it as is.
		Functions\when( 'esc_html' )->returnArg();

		Functions\expect( 'current_user_can' )->once()->with( 'rocket_manage_options' )->andReturn( true );
		Functions\expect( 'check_ajax_referer' )->once()->with( 'rocket_auto_config_log', '_ajax_nonce', false )->andReturn( false );
		$this->log->shouldReceive( 'expired' )->once()->andReturn( [ 'status' => 403, 'body' => 'expired' ] );
		$this->log->shouldReceive( 'build' )->never();
		Functions\expect( 'wp_die' )->once()->with( 'expired', '', [ 'response' => 403 ] );

		$this->subscriber->ajax_log();
	}

	public function testLogShouldPassTheJobIdAndEndWithWpDie() {
		// The CLI runner has always sent its headers, so the real subscriber escapes the text: keep it as is.
		Functions\when( 'esc_html' )->returnArg();

		$_GET['job'] = 'CONFIG--01HZX0000000000000000000AA';
		Functions\expect( 'current_user_can' )->once()->andReturn( true );
		Functions\expect( 'check_ajax_referer' )->once()->with( 'rocket_auto_config_log', '_ajax_nonce', false )->andReturn( 1 );
		$this->log->shouldReceive( 'build' )->once()->with( 'CONFIG--01HZX0000000000000000000AA' )->andReturn( [ 'status' => 200, 'body' => 'text' ] );
		Functions\expect( 'wp_die' )->once()->with( 'text', '', [ 'response' => 200 ] );

		$this->subscriber->ajax_log();

		unset( $_GET['job'] );
	}

	public function testLogShouldPassAnEmptyIdWhenTheJobIsMissingOrNotAText() {
		// The CLI runner has always sent its headers, so the real subscriber escapes the text: keep it as is.
		Functions\when( 'esc_html' )->returnArg();

		$_GET['job'] = [ 'a' ];
		Functions\expect( 'current_user_can' )->once()->andReturn( true );
		Functions\expect( 'check_ajax_referer' )->once()->andReturn( 1 );
		$this->log->shouldReceive( 'build' )->once()->with( '' )->andReturn( [ 'status' => 400, 'body' => 'bad' ] );
		Functions\expect( 'wp_die' )->once()->with( 'bad', '', [ 'response' => 400 ] );

		$this->subscriber->ajax_log();

		unset( $_GET['job'] );
	}

	public function testTheTextHeadersShouldBePlainTextWithNosniff() {
		// The constant is known to the analyser: the point of this test is to pin its value.
		$this->assertSame( // @phpstan-ignore method.alreadyNarrowedType
			[ 'Content-Type: text/plain; charset=utf-8', 'X-Content-Type-Options: nosniff' ],
			Subscriber::TEXT_HEADERS
		);
	}

	private function log_with_headers( bool $sent_ok ) {
		$subscriber = Mockery::mock( Subscriber::class, [ $this->actions, $this->log ] )->makePartial();
		$subscriber->shouldAllowMockingProtectedMethods();
		$subscriber->shouldReceive( 'send_text_headers' )->once()->andReturn( $sent_ok );

		$_GET['job'] = 'CONFIG--01HZX0000000000000000000AA';
		Functions\expect( 'current_user_can' )->once()->andReturn( true );
		Functions\expect( 'check_ajax_referer' )->once()->andReturn( 1 );
		$this->log->shouldReceive( 'build' )->once()->andReturn( [ 'status' => 200, 'body' => '<script>alert(1)</script>' ] );

		$subscriber->ajax_log();

		unset( $_GET['job'] );
	}

	public function testTheBodyShouldBeSentAsIsWhenThePlainTextHeadersWereSent() {
		Functions\expect( 'esc_html' )->never();
		Functions\expect( 'wp_die' )->once()->with( '<script>alert(1)</script>', '', [ 'response' => 200 ] );

		$this->log_with_headers( true );
	}

	public function testTheBodyShouldBeEscapedWhenTheHeadersWereAlreadySent() {
		Functions\when( 'esc_html' )->alias( 'htmlspecialchars' );
		Functions\expect( 'wp_die' )->once()->with( '&lt;script&gt;alert(1)&lt;/script&gt;', '', [ 'response' => 200 ] );

		$this->log_with_headers( false );
	}
}
