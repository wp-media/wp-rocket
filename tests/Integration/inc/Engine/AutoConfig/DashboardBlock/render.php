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
	 * @param bool  $available       Whether the feature is available on the site.
	 * @param array $recommendations Recommendations the data manager returns.
	 */
	private function block( bool $available, array $recommendations = [] ): DashboardBlock {
		$container = apply_filters( 'rocket_container', null );

		$config = Mockery::mock( Config::class );
		$config->shouldReceive( 'is_available' )->andReturn( $available );
		$config->shouldReceive( 'missing' )->andReturn( $available ? [] : [ 'The constant WP_ROCKET_AUTOCONFIG_URL is not defined in wp-config.php.' ] );
		$config->shouldReceive( 'unavailable_reason' )->andReturn( '' );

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

	public function testShouldShowWhatIsMissingAndNoStartButtonWhenUnavailable() {
		$html = $this->html( $this->block( false ) );

		$this->assertStringContainsString( 'WP_ROCKET_AUTOCONFIG_URL', $html );
		$this->assertStringNotContainsString( 'data-wpr-ac="start"', $html );
		$this->assertStringNotContainsString( '<textarea', $html );
	}

	public function testShouldShowTheBetaScreenWhenAvailable() {
		$html = $this->html( $this->block( true ) );

		$this->assertMatchesRegularExpression( '#<button[^>]*data-wpr-ac="start"[^>]*disabled[^>]*>\s*Test all recommendations#', $html );
		$this->assertStringContainsString( '>BETA</span>', $html );
		$this->assertStringContainsString( 'Users increase their performance score by 30% on average.', $html );
		$this->assertStringContainsString( 'data-wpr-ac="consent"', $html );
		$this->assertStringContainsString( 'data-wpr-ac="cancel"', $html );
		$this->assertStringContainsString( 'more than 1 hour', $html );
		$this->assertStringContainsString( 'deactivate WP Rocket', $html );
		$this->assertStringNotContainsString( 'data-wpr-ac="refresh"', $html );
		$this->assertStringNotContainsString( '<textarea', $html );

		foreach ( [ 'Analyze the website', 'Enable and analyze settings', 'Fine-tune settings', 'Summary' ] as $number => $title ) {
			$this->assertMatchesRegularExpression( '#data-wpr-ac="ui-step-' . ( $number + 1 ) . '">\s*<span[^>]*>' . $title . '</span>#', $html );
		}

		$this->assertSame( 3, substr_count( $html, 'Average duration:' ) );
		$this->assertMatchesRegularExpression( '#data-wpr-ac="ui-step-4">(?:(?!</li>).)*data-wpr-ac="settings"#s', $html );
	}

	public function testOptionsToTestShouldBeTheRecommendationsWithoutTheExcludedOptions() {
		$html = $this->html(
			$this->block(
				true,
				[
					[ 'option_slug' => 'minify_css', 'title' => 'Minify CSS files' ],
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

		$this->assertSame( [ 'minify_css', 'lazyload' ], $state['options'] );
		$this->assertSame( [ 'minify_css' => 'Minify CSS files' ], $state['labels'] );
		$this->assertNull( $state['job'] );
	}

	public function testShouldGiveTheRunningJobToTheScript() {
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

		$job = $this->state( $this->html( $this->block( true ) ) )['job'];

		$this->assertSame( self::JOB_ID, $job['id'] );
		$this->assertSame( 'running', $job['screen_state'] );
		$this->assertSame( [ '1' => 'done', '2' => 'running', '3' => 'pending', '4' => 'pending' ], $job['ui_steps'] );
		$this->assertArrayNotHasKey( 'service_url', $job );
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
