<?php

namespace WP_Rocket\Tests\Integration\inc\Engine\AutoConfig\DashboardBlock;

use Mockery;
use WP_Rocket\Engine\Admin\RocketInsights\Recommendations\DataManager;
use WP_Rocket\Engine\Admin\RocketInsights\Recommendations\Overrides\Overrides;
use WP_Rocket\Engine\AutoConfig\Config;
use WP_Rocket\Engine\AutoConfig\DashboardBlock;
use WP_Rocket\Engine\AutoConfig\JobStore;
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
		$data_manager->shouldReceive( 'get_recommendations' )->andReturn( [ 'recommendations' => $recommendations ] );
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
			$overrides
		);
	}

	private function html( DashboardBlock $block ): string {
		ob_start();
		$block->render();

		return ob_get_clean();
	}

	public function testBlockShouldBeHookedAfterTheRecommendations() {
		$this->assertSame( 21, has_action( 'rocket_dashboard_content', [ apply_filters( 'rocket_container', null )->get( 'auto_config_dashboard_subscriber' ), 'render_block' ] ) );
	}

	public function testShouldShowTheReasonAndNoStartButtonWhenUnavailable() {
		$html = $this->html( $this->block( false, [], 'The auto-config test requires HTTPS to use WordPress Application Passwords.' ) );

		$this->assertStringContainsString( 'requires HTTPS', $html );
		$this->assertStringNotContainsString( 'data-wpr-ac="start"', $html );
		$this->assertStringNotContainsString( '<textarea', $html );
		$this->assertStringNotContainsString( 'data-wpr-ac="cancel"', $html, 'Without an active test there is nothing to follow.' );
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
		$this->assertStringContainsString( 'data-wpr-ac="consent"', $html );
		$this->assertStringContainsString( 'data-wpr-ac="refresh"', $html );
		$this->assertStringContainsString( 'data-wpr-ac="cancel"', $html );
		$this->assertStringContainsString( 'data-wpr-ac="status"', $html );
		$this->assertStringContainsString( 'data-job-id="' . self::JOB_ID . '"', $html );
		$this->assertStringNotContainsString( 'data-wpr-ac="start"', $html );
		$this->assertStringNotContainsString( '<textarea', $html );
		$this->assertStringNotContainsString( 'more than 1 hour', $html );
	}

	public function testShouldPrintNothingWhenUnavailableWithoutAReason() {
		$this->assertSame( '', trim( $this->html( $this->block( false ) ) ) );
	}

	public function testShouldShowTheFormAndTheWarningWhenAvailable() {
		$html = $this->html( $this->block( true ) );

		$this->assertStringContainsString( 'data-wpr-ac="start"', $html );
		$this->assertStringContainsString( 'data-wpr-ac="refresh"', $html );
		$this->assertStringContainsString( 'data-wpr-ac="cancel"', $html );
		$this->assertStringContainsString( 'more than 1 hour', $html );
		$this->assertStringContainsString( 'deactivate WP Rocket', $html );
		$this->assertStringContainsString( 'Pages to test: up to 5', $html );
		$this->assertStringNotContainsString( 'Extra pages', $html );
		$this->assertSame( 1, substr_count( $html, '<textarea' ), 'Only the options field is left.' );
		$this->assertStringContainsString( '>Pages</th>', $html );
	}

	public function testOptionsFieldShouldBePrefilledWithoutTheExcludedOptions() {
		$html = $this->html(
			$this->block(
				true,
				[
					[ 'option_slug' => 'minify_css' ],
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

		$this->assertMatchesRegularExpression( '#<textarea[^>]*>[^<]*minify_css[^<]*lazyload[^<]*</textarea>#s', $html );

		foreach ( DashboardBlock::REFUSED_OPTIONS as $option ) {
			$this->assertStringNotContainsString( $option, $html );
		}
	}

	public function testFieldsShouldHaveNoNameAndButtonsShouldNotSubmitTheForm() {
		foreach ( [ true, false ] as $available ) {
			$html = $this->html( $this->block( $available ) );

			$this->assertDoesNotMatchRegularExpression( '/<(input|textarea|select|button)\b[^>]*\sname=/i', $html );
			$this->assertSame( 0, preg_match( '/<button\b(?![^>]*type="button")/i', $html ) );
		}
	}

	public function testShouldEscapeTheJobsAndLinkTheLogOnlyForAServiceJobId() {
		update_option( // @phpstan-ignore custom.rules.discourageOptionUsage
			JobStore::OPTION,
			[
				[
					'id'      => self::JOB_ID,
					'started' => time(),
					'state'   => JobStore::FINAL,
					'step'    => '<script>alert(1)</script>',
					'targets' => [
						[
							'id'  => 'home',
							'url' => 'https://example.org/',
						],
						[
							'id'  => 'post',
							'url' => 'https://example.org/a/?x=<b>y</b>&z=1',
						],
					],
					'summary' => [
						'outcome'          => '<b>x</b>',
						'restore_verified' => true,
					],
				],
				[
					'id'      => '',
					'started' => time(),
					'state'   => JobStore::ABANDONED,
					'step'    => 'start',
				],
			],
			false
		);

		$html = $this->html( $this->block( true ) );

		$this->assertStringNotContainsString( '<script>alert(1)</script>', $html );
		$this->assertStringContainsString( '&lt;script&gt;alert(1)&lt;/script&gt;', $html );
		$this->assertStringNotContainsString( '<b>x</b>', $html );
		$this->assertStringContainsString( '<div>https://example.org/</div>', $html );
		$this->assertStringContainsString( '<div>https://example.org/a/?x=&lt;b&gt;y&lt;/b&gt;&amp;z=1</div>', $html );
		$this->assertStringNotContainsString( '<b>y</b>', $html );
		$this->assertSame( 1, substr_count( $html, 'Open log' ) );
		$this->assertStringContainsString( 'rel="noopener noreferrer"', $html );
		// The address of the route is a path or, with plain permalinks, the rest_route argument.
		$this->assertMatchesRegularExpression( '#auto-config(?:/|%2F)jobs(?:/|%2F)' . self::JOB_ID . '(?:/|%2F)log#', $html );
		$this->assertStringContainsString( '_wpnonce=', $html );
	}

	public function testShouldNotPrintAnyPasswordOrLicenseKey() {
		$html = strtolower( $this->html( $this->block( true ) ) );

		$this->assertStringNotContainsString( 'application_password', $html );
		$this->assertStringNotContainsString( 'consumer_key', $html );
		$this->assertStringNotContainsString( 'consumer_email', $html );
	}
}
