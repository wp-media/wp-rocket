<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Integration\inc\Engine\Support\AppPasswordSweeper;

use WP_Application_Passwords;
use WP_Rocket\Dependencies\GroupOne\WapClient\AppPasswordGuard;
use WP_Rocket\Dependencies\GroupOne\WapClient\AppPasswordManager;
use WP_Rocket\Tests\Integration\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\Support\AppPasswordSweeper::revoke_expired
 *
 * Runs the sweep through its cron event, so the Subscriber wiring is covered too.
 *
 * @group Support
 */
class Test_RevokeExpired extends TestCase {
	/**
	 * Administrator user id.
	 *
	 * @var int
	 */
	private $user_id;

	/**
	 * Creates an administrator and enables Application Passwords and consent.
	 *
	 * @return void
	 */
	public function set_up() {
		parent::set_up();

		$this->user_id = self::factory()->user->create( [ 'role' => 'administrator' ] );
		wp_set_current_user( $this->user_id );

		add_filter( 'wp_is_application_passwords_available', '__return_true' );
		add_filter( 'wap_client_consent_granted', '__return_true' );

		$this->unregisterAllCallbacksExcept( 'rocket_support_revoke_expired_app_passwords', 'revoke_expired_app_passwords' );
	}

	/**
	 * Restores the hooks and filters changed in set_up().
	 *
	 * @return void
	 */
	public function tear_down() {
		$this->restoreWpHook( 'rocket_support_revoke_expired_app_passwords' );

		remove_filter( 'wp_is_application_passwords_available', '__return_true' );
		remove_filter( 'wap_client_consent_granted', '__return_true' );

		delete_transient( 'wap_grnd_' . $this->user_id . '_wprocket' );
		delete_site_transient( 'rocket_wap_sweep_last_run' );

		parent::tear_down();
	}

	/**
	 * The sweep revokes the expired WP Rocket and untracked WAP passwords and keeps every other one.
	 *
	 * @dataProvider configTestData
	 *
	 * @param array $config   Network, last sweep and passwords to create.
	 * @param array $expected Passwords kept and revoked, and whether the cached token is dropped.
	 *
	 * @return void
	 */
	public function testShouldRevokeOnlyExpiredWpRocketAndUntrackedPasswords( $config, $expected ) {
		if ( $config['multisite'] !== is_multisite() ) {
			$this->markTestSkipped( $config['multisite'] ? 'Needs a multisite run.' : 'Needs a single site run.' );
		}

		if ( false !== $config['last_run'] ) {
			set_site_transient( 'rocket_wap_sweep_last_run', $config['last_run'], HOUR_IN_SECONDS );
		}

		$uuids = $this->create_passwords( $config['passwords'] );

		// A token cached for the chat carries the WP Rocket password.
		set_transient( 'wap_grnd_' . $this->user_id . '_wprocket', 'token', HOUR_IN_SECONDS );

		do_action( 'rocket_support_revoke_expired_app_passwords' );

		foreach ( $expected['kept'] as $label ) {
			$this->assertNotNull( WP_Application_Passwords::get_user_application_password( $this->user_id, $uuids[ $label ] ), "The \"{$label}\" password must be kept." );
		}

		foreach ( $expected['revoked'] as $label ) {
			$this->assertNull( WP_Application_Passwords::get_user_application_password( $this->user_id, $uuids[ $label ] ), "The \"{$label}\" password must be revoked." );
		}

		foreach ( $config['passwords'] as $label => $password ) {
			if ( empty( $password['product'] ) ) {
				continue;
			}

			$tracked = get_user_meta( $this->user_id, AppPasswordGuard::build_meta_key( $password['product'] ), true );

			if ( in_array( $label, $expected['revoked'], true ) ) {
				$this->assertSame( '', $tracked, "The uuid of the revoked \"{$label}\" password must be deleted." );
			} else {
				$this->assertSame( $uuids[ $label ], $tracked, "The uuid of the kept \"{$label}\" password must stay." );
			}
		}

		$this->assertSame( $expected['token_forgotten'], false === get_transient( 'wap_grnd_' . $this->user_id . '_wprocket' ) );
	}

	/**
	 * Creates the case's passwords: chat passwords through the library, untracked WAP passwords with the
	 * library's app_id, the others as the user would.
	 *
	 * @param array $passwords Passwords keyed by label.
	 *
	 * @return array<string, string> Uuids keyed by label.
	 */
	private function create_passwords( array $passwords ): array {
		$manager = new AppPasswordManager();
		$uuids   = [];

		foreach ( $passwords as $label => $password ) {
			if ( ! empty( $password['product'] ) ) {
				$this->assertIsString( $manager->provision( $this->user_id, $password['product'], $label ) );
				$uuids[ $label ] = get_user_meta( $this->user_id, AppPasswordGuard::build_meta_key( $password['product'] ), true );
			} else {
				$args = [ 'name' => $label ];

				if ( ! empty( $password['untracked_wap'] ) ) {
					$args['app_id'] = AppPasswordManager::APP_ID;
				}

				$created = WP_Application_Passwords::create_new_application_password( $this->user_id, $args );
				$this->assertIsArray( $created );
				$uuids[ $label ] = $created[1]['uuid'];
			}

			$this->assertNotEmpty( $uuids[ $label ] );

			if ( ! empty( $password['backdate'] ) ) {
				$this->backdate( $uuids[ $label ] );
			}
		}

		return $uuids;
	}

	/**
	 * Moves the password creation time two hours back by writing the user meta, as core cannot change it.
	 *
	 * @param string $uuid Application Password uuid.
	 *
	 * @return void
	 */
	private function backdate( string $uuid ): void {
		$items = WP_Application_Passwords::get_user_application_passwords( $this->user_id );

		foreach ( $items as $key => $item ) {
			if ( $item['uuid'] === $uuid ) {
				$items[ $key ]['created'] = time() - 2 * HOUR_IN_SECONDS;
			}
		}

		update_user_meta( $this->user_id, WP_Application_Passwords::USERMETA_KEY_APPLICATION_PASSWORDS, $items );
	}
}
