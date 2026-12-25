<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\Support\Subscriber;

use WP_Rocket\Engine\Support\Subscriber;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\Support\Subscriber::get_subscribed_events
 *
 * @group Support
 */
class TestGetSubscribedEvents extends TestCase {
	public function testShouldNotSubscribeToTheWapClientCapabilityFilter() {
		$this->assertArrayNotHasKey( 'wap_client_capability', Subscriber::get_subscribed_events() );
	}

	public function testShouldStillRegisterTheColumnAndTheUnavailableNotice() {
		$events = Subscriber::get_subscribed_events();

		$this->assertSame( 'register_column', $events['admin_init'] );
		$this->assertSame( 'maybe_display_unavailable_notice', $events['admin_notices'] );
	}

	public function testShouldRevokeTheAppPasswordsOnDeactivation() {
		$this->assertSame( 'revoke_app_passwords', Subscriber::get_subscribed_events()['rocket_deactivation'] );
	}

	public function testShouldBootTheWapClientAfterAllPluginsAreLoaded() {
		$this->assertSame( [ 'boot_wap_client', 20 ], Subscriber::get_subscribed_events()['plugins_loaded'] );
	}

	public function testShouldLoadTheWapClientTranslationsOnInit() {
		$this->assertSame( 'load_wap_client_textdomain', Subscriber::get_subscribed_events()['init'] );
	}

	public function testShouldFilterTheAllowedIssuerHostsWithTwoArguments() {
		$this->assertSame( [ 'filter_allowed_issuer_hosts', 10, 2 ], Subscriber::get_subscribed_events()['wap_client_allowed_issuer_hosts'] );
	}
}
