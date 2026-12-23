<?php

namespace WP_Rocket\Tests\Integration\inc\Engine\AutoConfig\DashboardBlock;

use Mockery;
use WP_Rocket\Engine\Admin\RocketInsights\Recommendations\DataManager;
use WP_Rocket\Engine\Admin\RocketInsights\Recommendations\Overrides\Overrides;
use WP_Rocket\Engine\AutoConfig\Config;
use WP_Rocket\Engine\AutoConfig\DashboardBlock;
use WP_Rocket\Engine\AutoConfig\JobStore;
use WP_Rocket\Engine\AutoConfig\OptionList;
use WP_Rocket\Tests\Integration\IsolateHookTrait;
use WP_Rocket\Tests\Integration\TestCase;

/**
 * @covers \WP_Rocket\Engine\AutoConfig\DashboardBlock
 * @covers \WP_Rocket\Engine\AutoConfig\DashboardSubscriber
 * @uses   \WP_Rocket\Engine\AutoConfig\JobPresenter
 * @uses   \WP_Rocket\Engine\AutoConfig\JobStore
 * @uses   \WP_Rocket\Engine\AutoConfig\Credentials
 * @uses   \WP_Rocket\Abstract_Render::generate
 *
 * @group  AdminOnly
 * @group  AutoConfig
 */
class RenderTest extends TestCase {
	use IsolateHookTrait;

	const JOB_ID = 'CONFIG--01HZX0000000000000000000AA';

	public function set_up() {
		parent::set_up();

		update_option( JobStore::OPTION, [], false ); // @phpstan-ignore custom.rules.discourageOptionUsage
	}

	public function tear_down() {
		delete_option( JobStore::OPTION ); // @phpstan-ignore custom.rules.discourageOptionUsage

		parent::tear_down();
	}

	/**
	 * Builds the block with mocked collaborators that sit outside this feature (the service address constant, which
	 * cannot be defined per test, and the Rocket Insights recommendations), so the test depends on neither.
	 *
	 * @param bool   $available       Whether the feature is available on the site.
	 * @param array  $recommendations Recommendations the data manager returns.
	 * @param string $reason          Unavailable reason the config gives.
	 */
	private function block( bool $available, array $recommendations = [], string $reason = '' ): DashboardBlock {
		$container = apply_filters( 'rocket_container', null );

		$config = Mockery::mock( Config::class );
		$config->shouldReceive( 'is_available' )->andReturn( $available );
		$config->shouldReceive( 'unavailable_reason' )->andReturn( $reason );

		$data_manager = Mockery::mock( DataManager::class );
		$data_manager->shouldReceive( 'get_recommendations' )->andReturn(
			[
				'status'          => 'completed',
				'recommendations' => $recommendations,
			]
		);
		$data_manager->shouldReceive( 'has_tracked_pages' )->andReturn( true );
		$data_manager->shouldReceive( 'get_status' )->andReturn( 'completed' );

		$overrides = Mockery::mock( Overrides::class );
		$overrides->shouldReceive( 'remove_hidden' )->andReturnArg( 0 );

		return new DashboardBlock(
			$container->get( 'template_path' ) . '/settings/',
			$config,
			$container->get( 'auto_config_job_store' ),
			$container->get( 'auto_config_credentials' ),
			$data_manager,
			new OptionList( $data_manager, $overrides )
		);
	}

	/**
	 * Reads the JSON the view gives the script.
	 *
	 * @param string $html Rendered block.
	 */
	private function state( string $html ): array {
		$this->assertSame( 1, preg_match( '#data-state="([^"]*)"#', $html, $matches ) );

		return json_decode( html_entity_decode( $matches[1], ENT_QUOTES ), true );
	}

	private function html( DashboardBlock $block ): string {
		ob_start();
		$block->render();

		return ob_get_clean();
	}

	public function testBlockShouldBeHookedAfterTheRecommendations() {
		$this->assertSame( 21, has_action( 'rocket_dashboard_content', [ apply_filters( 'rocket_container', null )->get( 'auto_config_dashboard_subscriber' ), 'render_block' ] ) );
	}

	public function testBlockShouldBeHookedInTheRecommendationsSection() {
		$this->assertSame( 10, has_action( 'rocket_dashboard_recommendations_before_list', [ apply_filters( 'rocket_container', null )->get( 'auto_config_dashboard_subscriber' ), 'render_block' ] ) );
	}

	public function testShouldShowTheReasonAndADisabledButtonWhenUnavailable() {
		$html = $this->html( $this->block( false, [], 'The auto-config test requires HTTPS to use WordPress Application Passwords.' ) );

		$this->assertStringContainsString( 'requires HTTPS', $html );
		$this->assertMatchesRegularExpression( '#<button[^>]*data-wpr-ac="start"[^>]*disabled#', $html );
		$this->assertStringNotContainsString( 'data-wpr-ac="test"', $html );
	}

	public function testShouldKeepFollowingAndCancellingAnActiveTestWhenUnavailable() {
		update_option( // @phpstan-ignore custom.rules.discourageOptionUsage
			JobStore::OPTION,
			[
				[
					'id'          => self::JOB_ID,
					'user_id'     => get_current_user_id(),
					'service_url' => 'https://service.example.com',
					'started'     => time(),
					'state'       => JobStore::RUNNING,
					'step'        => 'measuring',
				],
			],
			false
		);

		$html = $this->html( $this->block( false, [], 'The auto-config test needs an active WP Rocket licence that includes AI features.' ) );

		$this->assertStringContainsString( 'needs an active WP Rocket licence', $html );
		$this->assertStringContainsString( 'data-wpr-ac="active-only"', $html );
		$this->assertMatchesRegularExpression( '#data-wpr-ac="test"(?![^>]*hidden)#', $html, 'The card of the running test is shown.' );
		$this->assertStringContainsString( 'data-wpr-ac="cancel"', $html );
		$this->assertStringContainsString( 'data-wpr-ac="status"', $html );
		$this->assertMatchesRegularExpression( '#<button[^>]*data-wpr-ac="start"[^>]*disabled#', $html );
	}

	public function testShouldPrintNothingWhenUnavailableWithoutAReason() {
		$this->assertSame( '', trim( $this->html( $this->block( false ) ) ) );
	}

	public function testShouldShowTheLauncherWhenAvailable() {
		$html = $this->html( $this->block( true, [ [ 'option_slug' => 'lazyload' ] ] ) );

		$this->assertStringContainsString( 'data-screen="launcher"', $html );
		$this->assertMatchesRegularExpression( '#<button[^>]*data-wpr-ac="start"(?![^>]*disabled)[^>]*>Unlock full performance</button>#', $html );
		$this->assertStringContainsString( 'Boost your performance score by 30% on average.', $html );
		$this->assertStringContainsString( '>Beta</span>', $html );
		$this->assertStringContainsString( 'WP Rocket AI tests every recommendation on your site, and you choose what to save.', $html );
		$this->assertStringContainsString( 'wpr-ai-test-lightbulb.svg', $html );
		$this->assertStringContainsString( 'Your settings are put back at the end of the test.', $html );
		$this->assertStringNotContainsString( 'Your settings are restored at the end.', $html );
		$this->assertStringNotContainsString( 'data-wpr-ac="consent"', $html );
		$this->assertMatchesRegularExpression( '#data-wpr-ac="test"\s+hidden#', $html );
		// The tooltip saying why Start waits: hidden while Start can be clicked.
		$this->assertStringContainsString( 'aria-describedby="wpr-ai-test-start-tip"', $html );
		$this->assertMatchesRegularExpression( '#id="wpr-ai-test-start-tip" role="tooltip" data-wpr-ac="start-tip" hidden>#', $html );
	}

	public function testShouldDisableStartAndSayWhyWhenNoRecommendationCanBeTested() {
		$html = $this->html( $this->block( true, [ [ 'option_slug' => 'delay_js' ], [ 'option_slug' => 'plugin_imagify' ] ] ) );

		$this->assertMatchesRegularExpression( '#<button[^>]*data-wpr-ac="start"[^>]*disabled#', $html );
		$this->assertMatchesRegularExpression( '#id="wpr-ai-test-start-tip" role="tooltip" data-wpr-ac="start-tip" >#', $html );
		$this->assertStringContainsString( 'There is no recommended setting to test right now. The test can start once Rocket Insights recommends one.', $html );
		$this->assertSame( [ 'optimize_css_delivery', 'delay_js_execution_safe_mode', 'minify_concatenate_js', 'plugin_imagify', 'plugin_rocketcdn', 'delay_js', 'remove_unused_css' ], $this->state( $html )['excluded'] );
	}

	public function testTestCardShouldHaveTheFourStepsTheComingSoonRowAndSaveAndCancel() {
		$html = $this->html( $this->block( true ) );

		$steps = [
			'Analyze the website'         => 'We analyze your main pages as they are today',
			'Enable and analyze settings' => 'Each setting is turned on',
			'Fine-tune settings'          => 'For settings that caused a regression',
			'Save settings'               => 'Ticked settings are turned on when you save. Unticked settings are turned off.',
		];
		$number = 0;

		foreach ( $steps as $title => $description ) {
			++$number;
			$this->assertMatchesRegularExpression( '#data-wpr-ac="ui-step-' . $number . '">.*?' . $number . '\.</span>\s*<span>' . $title . '</span>.*?' . preg_quote( $description, '#' ) . '#s', $html );
		}

		$this->assertMatchesRegularExpression( '#data-wpr-ac="settings-body"[^>]*hidden.*?<input type="checkbox" disabled>.*?Delay JavaScript execution.*?Coming soon.*?Remove Unused CSS.*?Coming soon#s', $html );
		$this->assertMatchesRegularExpression( '#data-wpr-ac="save-wrap" hidden>\s*<button type="button"[^>]*data-wpr-ac="save">Save settings</button>#', $html );
		$this->assertStringContainsString( 'wpr-table-list wpr-ai-test__settings', $html );
		$this->assertMatchesRegularExpression( '#data-wpr-ac="cancel">Cancel</button>#', $html );
		$this->assertMatchesRegularExpression( '#data-wpr-ac="log"[^>]*target="_blank" rel="noopener noreferrer"[^>]*>See log</a>#', $html );
	}

	public function testShouldNameTheRecommendedOptionsAndLeaveTheListToTheServer() {
		$html = $this->html(
			$this->block(
				true,
				[
					[ 'option_slug' => 'minify_css', 'title' => 'Minify CSS' ],
					[ 'option_slug' => 'cache_webp', 'title' => 'WebP <script>alert(1)</script>' ],
					[ 'option_slug' => 'optimize_css_delivery' ],
					[ 'option_slug' => 'lazyload' ],
					[ 'option_slug' => 'delay_js_execution_safe_mode' ],
					[ 'option_slug' => 'minify_concatenate_js' ],
					[ 'option_slug' => 'delay_js' ],
					[ 'option_slug' => 'remove_unused_css' ],
					[ 'option_slug' => 'plugin_imagify' ],
					[ 'option_slug' => 'plugin_rocketcdn' ],
				]
			)
		);

		$state = $this->state( $html );

		// The server builds the list to test when the test starts: the page gives none.
		$this->assertArrayNotHasKey( 'options', $state );
		// A setting keeps its own name; a recommendation title only names an option without one.
		$this->assertSame( 'Minify CSS files', $state['labels']['minify_css'] );
		$this->assertSame( 'WebP <script>alert(1)</script>', $state['labels']['cache_webp'] );
		$this->assertSame( 'LazyLoad for images', $state['labels']['lazyload'] );
		$this->assertStringNotContainsString( '<script>alert(1)</script>', $html );
		$this->assertFalse( $state['consent'] );
		$this->assertNull( $state['job'] );
	}

	public function testWithoutRecommendationsShouldNameTheDefaultOptions() {
		$state = $this->state( $this->html( $this->block( true ) ) );

		$this->assertSame( 'Load JavaScript deferred', $state['labels']['defer_all_js'] );
	}

	public function testComingSoonOptionsRemovedByTheFilterShouldNotBeListed() {
		$callback = function ( $options ) {
			return array_diff( $options, [ 'delay_js' ] );
		};
		add_filter( 'rocket_auto_config_coming_soon_options', $callback );

		$html = $this->html( $this->block( true ) );

		remove_filter( 'rocket_auto_config_coming_soon_options', $callback );

		// delay_js is tested now, so it is not listed; Remove Unused CSS stays listed.
		$this->assertStringNotContainsString( 'Delay JavaScript execution</span>', $html );
		$this->assertStringContainsString( 'Remove Unused CSS</span>', $html );
	}

	public function testShouldGiveTheComingSoonOptionsToTheScript() {
		$state = $this->state( $this->html( $this->block( true ) ) );

		$this->assertSame( [ 'delay_js', 'remove_unused_css' ], $state['comingSoon'] );
		$this->assertSame( [], $state['added'] );
	}

	public function testAComingSoonOptionTheOptionsFilterAddsShouldNotBeListedAsComingSoon() {
		$callback = function ( $options ) {
			$options[] = 'remove_unused_css';

			return $options;
		};
		add_filter( 'rocket_auto_config_options', $callback );

		$html = $this->html( $this->block( true ) );

		remove_filter( 'rocket_auto_config_options', $callback );

		$state = $this->state( $html );

		$this->assertSame( [ 'delay_js' ], $state['comingSoon'] );
		$this->assertSame( [ 'remove_unused_css' ], $state['added'] );
		$this->assertNotContains( 'remove_unused_css', $state['excluded'] );
		$this->assertStringContainsString( 'Delay JavaScript execution</span>', $html );
		$this->assertStringNotContainsString( 'Remove Unused CSS</span>', $html );
	}

	public function testShouldShowTheTestCardForTheRunningJob() {
		update_option( // @phpstan-ignore custom.rules.discourageOptionUsage
			JobStore::OPTION,
			[
				[
					'id'            => self::JOB_ID,
					'started'       => time(),
					'state'         => JobStore::RUNNING,
					'service_state' => 'running',
					'ui_steps'      => [ 1 => 'done', 2 => 'running', 3 => 'pending', 4 => 'pending' ],
				],
			],
			false
		);

		$html = $this->html( $this->block( true ) );
		$job  = $this->state( $html )['job'];

		$this->assertStringContainsString( 'data-screen="test"', $html );
		$this->assertMatchesRegularExpression( '#data-wpr-ac="cta"\s+hidden#', $html );
		$this->assertSame( self::JOB_ID, $job['id'] );
		$this->assertSame( 'running', $job['screen_state'] );
		$this->assertSame( [ '1' => 'done', '2' => 'running', '3' => 'pending', '4' => 'pending' ], $job['ui_steps'] );
		// The address of the route is a path or, with plain permalinks, the rest_route argument.
		$this->assertMatchesRegularExpression( '#auto-config(?:/|%2F)jobs(?:/|%2F)' . self::JOB_ID . '(?:/|%2F)log#', $job['log_url'] );
		$this->assertArrayNotHasKey( 'service_url', $job );
	}

	public function testShouldGiveTheLauncherBackWithoutJobAfterACancelledJobWhoseSettingsAreProvenBack() {
		update_option( // @phpstan-ignore custom.rules.discourageOptionUsage
			JobStore::OPTION,
			[
				[
					'id'            => self::JOB_ID,
					'started'       => time(),
					'state'         => JobStore::FINAL,
					'service_state' => 'cancelled',
					'summary'       => [
						'outcome'          => 'cancelled',
						'restore_verified' => true,
						'restore_full'     => true,
					],
				],
			],
			false
		);

		$html = $this->html( $this->block( true ) );

		$this->assertStringContainsString( 'data-screen="launcher"', $html );
		$this->assertNull( $this->state( $html )['job'] );
	}

	public function testShouldKeepTheWarningOfAnUnprovenCancelledJobAfterAReload() {
		update_option( // @phpstan-ignore custom.rules.discourageOptionUsage
			JobStore::OPTION,
			[
				[
					'id'            => self::JOB_ID,
					'started'       => time(),
					'state'         => JobStore::FINAL,
					'service_state' => 'cancelled',
				],
			],
			false
		);

		$html = $this->html( $this->block( true, [ [ 'option_slug' => 'lazyload' ] ] ) );
		$job  = $this->state( $html )['job'];

		$this->assertStringContainsString( 'data-screen="launcher"', $html );
		$this->assertSame( 'cancelled', $job['screen_state'] );
		$this->assertSame( 'We could not confirm your settings were put back after the test. Please check your WP Rocket settings.', $job['restore_message'] );
		$this->assertMatchesRegularExpression( '#<button[^>]*data-wpr-ac="start"(?![^>]*disabled)[^>]*>#', $html );
	}

	public function testShouldKeepTheWarningOfAnAbandonedJobAfterAReload() {
		update_option( // @phpstan-ignore custom.rules.discourageOptionUsage
			JobStore::OPTION,
			[
				[
					'id'      => self::JOB_ID,
					'started' => time() - 2 * HOUR_IN_SECONDS,
					'state'   => JobStore::ABANDONED,
				],
			],
			false
		);

		$html = $this->html( $this->block( true, [ [ 'option_slug' => 'lazyload' ] ] ) );
		$job  = $this->state( $html )['job'];

		$this->assertStringContainsString( 'data-screen="launcher"', $html );
		$this->assertSame( 'failed', $job['screen_state'] );
		$this->assertSame( 'We could not confirm your settings were put back after the test. Please check your WP Rocket settings.', $job['restore_message'] );
		$this->assertMatchesRegularExpression( '#<button[^>]*data-wpr-ac="start"(?![^>]*disabled)[^>]*>#', $html );
	}

	public function testShouldKeepTheWarningOfAnAbandonedTimedOutStartAfterAReload() {
		update_option( // @phpstan-ignore custom.rules.discourageOptionUsage
			JobStore::OPTION,
			[
				[
					'id'      => '',
					'started' => time() - 2 * HOUR_IN_SECONDS,
					'state'   => JobStore::ABANDONED,
				],
			],
			false
		);

		$html = $this->html( $this->block( true, [ [ 'option_slug' => 'lazyload' ] ] ) );
		$job  = $this->state( $html )['job'];

		$this->assertStringContainsString( 'data-screen="launcher"', $html );
		$this->assertSame( '', $job['id'] );
		$this->assertSame( 'We could not confirm your settings were put back after the test. Please check your WP Rocket settings.', $job['restore_message'] );
		$this->assertMatchesRegularExpression( '#<button[^>]*data-wpr-ac="start"(?![^>]*disabled)[^>]*>#', $html );
	}

	public function testShouldWarnOnTheLauncherWhenATimedOutJobDidNotVerifyItsRestore() {
		update_option( // @phpstan-ignore custom.rules.discourageOptionUsage
			JobStore::OPTION,
			[
				[
					'id'            => self::JOB_ID,
					'started'       => time(),
					'state'         => JobStore::FINAL,
					'service_state' => 'failed',
					'error'         => 'job_timeout',
					'summary'       => [
						'outcome'          => 'failed',
						'restore_verified' => false,
						'failure_reason'   => 'job_timeout',
					],
				],
			],
			false
		);

		$html = $this->html( $this->block( true ) );
		$job  = $this->state( $html )['job'];

		$this->assertStringContainsString( 'data-screen="launcher"', $html );
		$this->assertSame( 'failed', $job['screen_state'] );
		$this->assertSame( 'The test could not be completed.', $job['screen_message'] );
		$this->assertSame( 'We could not confirm your settings were put back after the test. Please check your WP Rocket settings.', $job['restore_message'] );
	}

	public function testShouldSayTheSettingsAreBackForAFinishedJobWithAVerifiedFullRestore() {
		update_option( // @phpstan-ignore custom.rules.discourageOptionUsage
			JobStore::OPTION,
			[
				[
					'id'            => self::JOB_ID,
					'started'       => time(),
					'state'         => JobStore::FINAL,
					'service_state' => 'succeeded',
					'settings'      => [ [ 'option' => 'lazyload', 'status' => 'enabled' ] ],
					'summary'       => [
						'outcome'          => 'succeeded',
						'restore_verified' => true,
						'restore_full'     => true,
					],
				],
			],
			false
		);

		$html = $this->html( $this->block( true ) );
		$job  = $this->state( $html )['job'];

		$this->assertStringContainsString( 'data-screen="test"', $html );
		$this->assertSame( 'finished', $job['screen_state'] );
		$this->assertSame( 'Your settings are as they were before the test.', $job['restore_message'] );
	}

	public function testShouldExplainWhyStartIsDisabledOnlyOnceSaved() {
		$tip = "The remaining recommendations can't be activated automatically yet";

		$this->assertStringNotContainsString( 'wpr-ai-test__saved-tip', $this->html( $this->block( true ) ) );
		$this->assertStringNotContainsString( 'automatically yet', $this->html( $this->block( true ) ) );
		$this->assertStringContainsString( 'id="wpr-ai-test-start-tip"', $this->html( $this->block( true ) ) );

		update_option( // @phpstan-ignore custom.rules.discourageOptionUsage
			JobStore::OPTION,
			[
				[
					'id'            => self::JOB_ID,
					'started'       => time(),
					'state'         => JobStore::FINAL,
					'service_state' => 'succeeded',
					'saved'         => true,
				],
			],
			false
		);

		$html = $this->html( $this->block( true ) );

		$this->assertStringContainsString( esc_html( $tip ), $html );
		$this->assertStringContainsString( 'role="tooltip"', $html );
		$this->assertMatchesRegularExpression( '#<span class="wpr-ai-test__start[^"]*" tabindex="0" aria-describedby="wpr-ai-test-saved"#', $html );
		$this->assertMatchesRegularExpression( '#<button[^>]*data-wpr-ac="start"[^>]*disabled#', $html );
		$this->assertStringNotContainsString( 'id="wpr-ai-test-start-tip"', $html );
	}

	public function testFieldsShouldHaveNoNameAndButtonsShouldNotSubmitTheForm() {
		foreach ( [ true, false ] as $available ) {
			$html = $this->html( $this->block( $available ) );

			$this->assertDoesNotMatchRegularExpression( '/<(input|textarea|select|button)\b[^>]*\sname=/i', $html );
			$this->assertSame( 0, preg_match( '/<button\b(?![^>]*type="button")/i', $html ) );
		}
	}

	public function testShouldNotPrintAnyPasswordOrLicenseKey() {
		$html = strtolower( $this->html( $this->block( true ) ) );

		$this->assertStringNotContainsString( 'application_password', $html );
		$this->assertStringNotContainsString( 'consumer_key', $html );
		$this->assertStringNotContainsString( 'consumer_email', $html );
	}
}
