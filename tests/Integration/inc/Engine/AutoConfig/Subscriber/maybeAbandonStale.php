<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Integration\inc\Engine\AutoConfig\Subscriber;

use WP_Rocket\Engine\AutoConfig\JobStore;
use WP_Rocket\Tests\Integration\CapTrait;
use WPMedia\PHPUnit\Integration\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Subscriber::maybe_abandon_stale
 *
 * @uses \WP_Rocket\Engine\AutoConfig\Actions
 * @uses \WP_Rocket\Engine\AutoConfig\Credentials
 * @uses \WP_Rocket\Engine\AutoConfig\JobStore
 *
 * @group AdminOnly
 * @group AutoConfig
 */
class Test_MaybeAbandonStale extends TestCase {
	use CapTrait;

	const JOB_ID = 'CONFIG--01HZX0000000000000000000AA';

	public static function set_up_before_class() {
		parent::set_up_before_class();

		self::hasAdminCapBeforeClass();
	}

	public static function tear_down_after_class() {
		self::resetAdminCap();

		parent::tear_down_after_class();
	}

	public function set_up() {
		parent::set_up();

		self::setAdminCap();
		$this->clear_jobs();
		wp_set_current_user( $this->factory()->user->create( [ 'role' => 'administrator' ] ) );
	}

	public function tear_down() {
		$this->clear_jobs();
		wp_set_current_user( 0 );

		parent::tear_down();
	}

	public function testShouldBeHookedOnTheSettingsPage() {
		$this->assertTrue( (bool) has_action( 'load-settings_page_wprocket' ) );
	}

	public function testOpeningTheSettingsPageWithoutAnActiveJobShouldTakeNoLockAndWriteNothing() {
		do_action( 'load-settings_page_wprocket' );

		$this->assertFalse( $this->stored_jobs() );
		$this->assertNull( $this->lock_row() );
	}

	public function testOpeningTheSettingsPageShouldAbandonAJobOlderThanAnHour() {
		$this->store_jobs( [ $this->job( time() - 2 * HOUR_IN_SECONDS ) ] );

		do_action( 'load-settings_page_wprocket' );

		$jobs = $this->stored_jobs();

		$this->assertSame( JobStore::ABANDONED, $jobs[0]['state'] );
		$this->assertNull( $this->lock_row(), 'The lock is released.' );
	}

	public function testOpeningTheSettingsPageShouldLeaveAYoungJobAlone() {
		$job = $this->job( time() - 600 );
		$this->store_jobs( [ $job ] );

		do_action( 'load-settings_page_wprocket' );

		$this->assertSame( [ $job ], $this->stored_jobs() );
		$this->assertNull( $this->lock_row() );
	}

	public function testOpeningTheSettingsPageWithoutTheCapabilityShouldLeaveAnOldJobAlone() {
		$job = $this->job( time() - 2 * HOUR_IN_SECONDS );
		$this->store_jobs( [ $job ] );
		wp_set_current_user( $this->factory()->user->create( [ 'role' => 'editor' ] ) );

		do_action( 'load-settings_page_wprocket' );

		$this->assertSame( [ $job ], $this->stored_jobs() );
	}

	private function job( int $started ): array {
		return [
			'id'          => self::JOB_ID,
			'user_id'     => 1,
			'service_url' => 'https://service.example.com',
			'started'     => $started,
			'state'       => JobStore::RUNNING,
			'step'        => '',
			'error'       => '',
			'summary'     => null,
		];
	}

	// The plugin option functions are discouraged in plugin code; here they read and write what the code under test saved. One targeted ignore each.

	private function stored_jobs() {
		return get_option( JobStore::OPTION ); // @phpstan-ignore custom.rules.discourageOptionUsage
	}

	private function store_jobs( array $jobs ) {
		update_option( JobStore::OPTION, $jobs, false ); // @phpstan-ignore custom.rules.discourageOptionUsage
	}

	private function clear_jobs() {
		delete_option( JobStore::OPTION ); // @phpstan-ignore custom.rules.discourageOptionUsage
		delete_option( JobStore::LOCK ); // @phpstan-ignore custom.rules.discourageOptionUsage
	}

	private function lock_row() {
		global $wpdb;

		return $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", JobStore::LOCK ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
}
