<?php

namespace WP_Rocket\Tests\Integration\inc\Engine\AutoConfig\LogsPage;

use Mockery;
use WP_Rocket\Engine\Admin\RocketInsights\Recommendations\DataManager;
use WP_Rocket\Engine\Admin\RocketInsights\Recommendations\Overrides\Overrides;
use WP_Rocket\Engine\AutoConfig\Config;
use WP_Rocket\Engine\AutoConfig\DashboardBlock;
use WP_Rocket\Engine\AutoConfig\JobStore;
use WP_Rocket\Engine\AutoConfig\OptionList;
use WP_Rocket\Tests\Integration\CapTrait;
use WP_Rocket\Tests\Integration\TestCase;

/**
 * Test class covering the Logs page: its menu entry, its markup and who sees it, and that the dashboard block still renders as before.
 *
 * The dashboard block is compared with a pinned copy of its HTML (the address nonce replaced by a placeholder), with and
 * without a job: nothing of the Logs page may change what the dashboard prints.
 *
 * @covers \WP_Rocket\Engine\AutoConfig\LogsPage
 * @covers \WP_Rocket\Engine\AutoConfig\LogsSubscriber
 * @uses   \WP_Rocket\Engine\AutoConfig\JobPresenter
 * @uses   \WP_Rocket\Engine\AutoConfig\JobStore
 * @uses   \WP_Rocket\Engine\AutoConfig\Credentials
 * @uses   \WP_Rocket\Abstract_Render::generate
 *
 * @group  AdminOnly
 * @group  AutoConfig
 */
class RenderTest extends TestCase {
	use CapTrait;

	const JOB_A    = 'CONFIG--01HZX0000000000000000000AA';
	const JOB_B    = 'CONFIG--01HZX0000000000000000000BB';
	const FIXTURES = WP_ROCKET_TESTS_FIXTURES_DIR . '/inc/Engine/AutoConfig/LogsPage/';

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
		update_option( JobStore::OPTION, [], false ); // @phpstan-ignore custom.rules.discourageOptionUsage
		// The labels of the list depend on the site timezone: fix it.
		update_option( 'timezone_string', 'UTC', false ); // @phpstan-ignore custom.rules.discourageOptionUsage
		wp_set_current_user( $this->factory()->user->create( [ 'role' => 'administrator' ] ) );
	}

	public function tear_down() {
		foreach ( [ 'consumer_email', 'consumer_key', 'secret_key' ] as $name ) {
			remove_all_filters( 'pre_get_rocket_option_' . $name );
		}

		delete_option( JobStore::OPTION ); // @phpstan-ignore custom.rules.discourageOptionUsage
		delete_option( 'timezone_string' ); // @phpstan-ignore custom.rules.discourageOptionUsage
		wp_set_current_user( 0 );

		parent::tear_down();
	}

	private function auto_config_container() {
		return apply_filters( 'rocket_container', null );
	}

	/**
	 * Sets a license that looks valid to rocket_valid_key(), without any real value.
	 */
	private function set_valid_license(): void {
		$license = [
			'pre_get_rocket_option_consumer_email' => 'owner@example.com',
			'pre_get_rocket_option_consumer_key'   => '12345678',
			'pre_get_rocket_option_secret_key'     => hash( 'crc32', 'owner@example.com' ),
		];

		foreach ( $license as $hook => $value ) {
			add_filter(
				$hook,
				function () use ( $value ) {
					return $value;
				}
			);
		}
	}

	private function store( array $jobs ): void {
		update_option( JobStore::OPTION, $jobs, false ); // @phpstan-ignore custom.rules.discourageOptionUsage
	}

	private function two_jobs(): array {
		return [
			[
				'id'      => self::JOB_A,
				'started' => 1700000000,
				'state'   => JobStore::FINAL,
				'step'    => '<script>alert(1)</script>',
			],
			[
				'id'      => self::JOB_B,
				'started' => 1700003600,
				'state'   => JobStore::FINAL,
				'step'    => '',
			],
		];
	}

	private function page_html(): string {
		ob_start();
		do_action( 'rocket_settings_pages_content' );

		return (string) ob_get_clean();
	}

	/**
	 * Prints the dashboard block with collaborators outside this feature mocked, as the dashboard test does.
	 */
	private function dashboard_block(): DashboardBlock {
		$config = Mockery::mock( Config::class );
		$config->shouldReceive( 'is_available' )->andReturn( true );
		$config->shouldReceive( 'missing' )->andReturn( [] );
		$config->shouldReceive( 'unavailable_reason' )->andReturn( '' );

		$data_manager = Mockery::mock( DataManager::class );
		$data_manager->shouldReceive( 'get_recommendations' )->andReturn( [ 'recommendations' => [ [ 'option_slug' => 'minify_css' ] ] ] );
		$data_manager->shouldReceive( 'has_tracked_pages' )->andReturn( true );
		$data_manager->shouldReceive( 'get_status' )->andReturn( 'completed' );

		$overrides = Mockery::mock( Overrides::class );
		$overrides->shouldReceive( 'remove_hidden' )->andReturnArg( 0 );

		return new DashboardBlock(
			$this->auto_config_container()->get( 'template_path' ) . '/settings/',
			$config,
			$this->auto_config_container()->get( 'auto_config_job_store' ),
			$this->auto_config_container()->get( 'auto_config_credentials' ),
			$data_manager,
			new OptionList( $data_manager, $overrides )
		);

	}

	private function dashboard_html(): string {
		$block = $this->dashboard_block();

		ob_start();
		$block->render();

		return preg_replace( '/_wpnonce=[0-9a-f]+/', '_wpnonce=NONCE', (string) ob_get_clean() );
	}

	public function testThePageShouldBeHookedForTheAdministratorsOnly() {
		$subscriber = $this->auto_config_container()->get( 'auto_config_logs_subscriber' );

		$this->assertSame( 10, has_action( 'rocket_settings_pages_content', [ $subscriber, 'render_page' ] ) );
		$this->assertSame( 10, has_filter( 'rocket_settings_menu_navigation', [ $subscriber, 'add_menu_item' ] ) );
	}

	public function testTheMenuShouldListLogsInTheToolsGroup() {
		$this->set_valid_license();

		$navigation = apply_filters( 'rocket_settings_menu_navigation', [] );

		$this->assertSame( 'logs', $navigation['logs']['id'] );
		$this->assertSame( 'tools', $navigation['logs']['group'] );
		$this->assertSame( 'Logs', $navigation['logs']['title'] );
		$this->assertSame( 'History of your tests', $navigation['logs']['menu_description'] );
	}

	public function testTheMenuShouldNotListLogsWithoutAValidLicense() {
		$navigation = apply_filters( 'rocket_settings_menu_navigation', [] );

		$this->assertArrayNotHasKey( 'logs', $navigation );
	}

	public function testTheToolsGroupShouldListLogsAfterAddons() {
		$render = $this->auto_config_container()->get( 'settings_render' );
		$render->set_settings(
			[
				'tools'  => [
					'id'    => 'tools',
					'title' => 'Tools',
					'group' => 'tools',
				],
				'addons' => [
					'id'    => 'addons',
					'title' => 'Add-ons',
					'group' => 'tools',
				],
			]
		);

		$this->set_valid_license();

		ob_start();
		$render->render_navigation();
		$html = (string) ob_get_clean();

		$tools  = strpos( $html, 'id="wpr-nav-tools"' );
		$addons = strpos( $html, 'id="wpr-nav-addons"' );
		$logs   = strpos( $html, 'id="wpr-nav-logs"' );
		$group  = strpos( $html, 'id="wpr-nav-group-tools"' );

		$this->assertNotFalse( $group );
		$this->assertGreaterThan( $group, $tools );
		$this->assertGreaterThan( $tools, $addons );
		$this->assertGreaterThan( $addons, $logs );
		$this->assertStringContainsString( 'Logs', $html );
	}

	public function testShouldListTheJobsNewestFirstInTheSiteTimezoneWithAnUtcNote() {
		update_option( 'timezone_string', 'Europe/Paris', false ); // @phpstan-ignore custom.rules.discourageOptionUsage
		$this->store( $this->two_jobs() );

		$html = $this->page_html();

		$this->assertStringContainsString( '<div id="logs" class="wpr-Page wpr-Logs">', $html );
		$this->assertStringContainsString( 'History of the tests run on your site. Each log opens in a new tab.', $html );
		$this->assertStringNotContainsString( 'share', $html );
		$this->assertStringContainsString( 'Times inside a log are in UTC.', $html );
		$this->assertStringContainsString( 'timezone. Times inside', $html );
		$this->assertStringNotContainsString( 'needs a reload', $html );
		$this->assertLessThan( strpos( $html, 'Times inside a log' ), strrpos( $html, '</ul>' ) );
		$this->assertStringNotContainsString( 'No test yet.', $html );
		$this->assertSame( 2, substr_count( $html, 'Open log' ) );
		$this->assertStringNotContainsString( 'type="submit"', $html );

		// 1700003600 is 2023-11-14 23:13:20 UTC, so 00:13 in Paris on the 15th; the older job is an hour before.
		$newer = strpos( $html, 'Nov 15, 2023, 00:13' );
		$older = strpos( $html, 'Nov 14, 2023, 23:13' );

		$this->assertNotFalse( $newer );
		$this->assertNotFalse( $older );
		$this->assertLessThan( $older, $newer );
	}

	public function testTheButtonShouldOpenTheTextLogInANewTabSafely() {
		$this->store( $this->two_jobs() );

		$html = $this->page_html();

		$this->assertMatchesRegularExpression( '#<a class="wpr-Logs-open" href="[^"]*auto-config(?:/|%2F)jobs(?:/|%2F)' . self::JOB_B . '(?:/|%2F)log[^"]*format=text[^"]*"[^>]*target="_blank" rel="noopener noreferrer"#', $html );
		$this->assertStringContainsString( '_wpnonce=', $html );
		$this->assertSame( 2, substr_count( $html, '<span class="screen-reader-text">' ) );
		$this->assertMatchesRegularExpression( '#Open log\s*<span class="screen-reader-text">\s*of Nov 14, 2023, 23:13 \(opens in a new tab\)\s*</span>#', $html );
		$this->assertMatchesRegularExpression( '#of Nov 14, 2023, 22:13 \(opens in a new tab\)#', $html );
		$this->assertSame( 2, substr_count( $html, '<svg class="wpr-Logs-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true" focusable="false">' ) );
		$this->assertStringNotContainsString( 'wpr-icon-report', $html );
		$this->assertSame( 2, substr_count( $html, '<strong class="wpr-Logs-date">' ) );
		$this->assertStringNotContainsString( 'wpr-button', $html );
		$this->assertStringContainsString( '<svg', $html );
		$this->assertStringContainsString( 'aria-hidden="true"', $html );
	}

	public function testShouldEscapeTheTextOfTheJobsAndShowNoSecret() {
		$this->store( $this->two_jobs() );

		$html = strtolower( $this->page_html() );

		$this->assertStringNotContainsString( '<script>alert(1)</script>', $html );
		$this->assertStringNotContainsString( 'application_password', $html );
		$this->assertStringNotContainsString( 'consumer_key', $html );
		$this->assertStringNotContainsString( 'consumer_email', $html );
	}

	public function testShouldShowAClearMessageWhenThereIsNoTest() {
		$html = $this->page_html();

		$this->assertStringContainsString( '<div id="logs" class="wpr-Page wpr-Logs">', $html );
		$this->assertStringContainsString( 'No test yet.', $html );
		$this->assertStringNotContainsString( '<ul class="wpr-Logs-list"', $html );
		$this->assertStringNotContainsString( 'Open log', $html );
		$this->assertStringContainsString( 'Times inside a log are in UTC.', $html );
	}

	public function testAJobWithoutAServiceJobIdShouldHaveNoButton() {
		$this->store(
			[
				[
					'id'      => '',
					'started' => 1700000000,
					'state'   => JobStore::ABANDONED,
					'step'    => 'start',
				],
			]
		);

		$html = $this->page_html();

		$this->assertSame( 1, substr_count( $html, 'wpr-Logs-item' ) );
		$this->assertStringContainsString( 'Nov 14, 2023, 22:13', $html );
		$this->assertStringNotContainsString( 'Open log', $html );
		$this->assertStringNotContainsString( '<a ', $html );
	}

	public function testShouldListAtMostFiftyJobs() {
		$jobs = [];

		for ( $i = 0; $i < 60; $i++ ) {
			$jobs[] = [
				'id'      => 'CONFIG--01HZX' . sprintf( '%021d', $i ),
				'started' => 1700000000 + $i * 60,
				'state'   => JobStore::FINAL,
				'step'    => '',
			];
		}

		$this->store( $jobs );

		$this->assertSame( 50, substr_count( $this->page_html(), 'Open log' ) );
	}

	public function testAUserWhoCannotManageTheOptionsShouldSeeNeitherTheMenuNorThePage() {
		$this->store( $this->two_jobs() );
		wp_set_current_user( $this->factory()->user->create( [ 'role' => 'subscriber' ] ) );

		$this->assertArrayNotHasKey( 'logs', apply_filters( 'rocket_settings_menu_navigation', [] ) );
		$this->assertSame( '', $this->page_html() );
	}

	public function testTheDashboardShouldPrintTheSameBlockWithoutAJob() {
		$this->assertSame( file_get_contents( self::FIXTURES . 'dashboard-block-without-job.html' ), $this->dashboard_html() );
	}

	public function testTheDashboardShouldPrintTheSameBlockWithJobs() {
		// Jobs whose settings are proven back leave the dashboard as it is; an unproven restore keeps its warning on screen.
		$this->store(
			array_map(
				static function ( array $job ): array {
					$job['plugin_restored'] = 'full';

					return $job;
				},
				$this->two_jobs()
			)
		);

		$this->assertSame( file_get_contents( self::FIXTURES . 'dashboard-block-with-jobs.html' ), $this->dashboard_html() );
	}

	public function testTheDashboardLogAddressShouldKeepThePrettyJsonOutput() {
		$job              = $this->two_jobs()[1];
		$job['state']     = JobStore::RUNNING;
		$this->store( [ $job ] );

		$data = $this->dashboard_block()->get_data();

		$this->assertNotNull( $data['active_job'] );
		$this->assertMatchesRegularExpression( '#auto-config(?:/|%2F)jobs(?:/|%2F)' . self::JOB_B . '(?:/|%2F)log#', $data['active_job']['log_url'] );
		$this->assertStringContainsString( '_wpnonce=', $data['active_job']['log_url'] );
		$this->assertDoesNotMatchRegularExpression( '/format(=|%3D)/i', wp_json_encode( $data ) );
		$this->assertDoesNotMatchRegularExpression( '/format(=|%3D)/i', $this->dashboard_html() );
	}

	public function testTheDashboardShouldStayHookedAsBefore() {
		$subscriber = $this->auto_config_container()->get( 'auto_config_dashboard_subscriber' );

		$this->assertSame( 21, has_action( 'rocket_dashboard_content', [ $subscriber, 'render_block' ] ) );
		$this->assertSame( 10, has_filter( 'rocket_localize_admin_script', [ $subscriber, 'add_localize_script_data' ] ) );
	}
}
