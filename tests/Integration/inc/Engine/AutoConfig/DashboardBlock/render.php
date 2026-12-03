<?php

namespace WP_Rocket\Tests\Integration\inc\Engine\AutoConfig\DashboardBlock;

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

	private function block( bool $available ): DashboardBlock {
		$container = apply_filters( 'rocket_container', null );
		$config    = new class( $available ) extends Config {
			private $available;

			public function __construct( bool $available ) {
				$this->available = $available;
			}

			public function is_available(): bool {
				return $this->available;
			}

			public function missing(): array {
				return $this->available ? [] : [ 'The constant WP_ROCKET_AUTOCONFIG_URL is not defined in wp-config.php.' ];
			}
		};

		return new DashboardBlock(
			$container->get( 'template_path' ) . '/settings/',
			$config,
			$container->get( 'auto_config_job_store' ),
			$container->get( 'auto_config_credentials' ),
			$container->get( 'ri_recommendations_data_manager' ),
			$container->get( 'ri_recommendation_overrides' )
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

	public function testShouldShowWhatIsMissingAndNoStartButtonWhenUnavailable() {
		$html = $this->html( $this->block( false ) );

		$this->assertStringContainsString( 'WP_ROCKET_AUTOCONFIG_URL', $html );
		$this->assertStringNotContainsString( 'data-wpr-ac="start"', $html );
		$this->assertStringNotContainsString( '<textarea', $html );
	}

	public function testShouldShowTheFormAndTheWarningWhenAvailable() {
		$html = $this->html( $this->block( true ) );

		$this->assertStringContainsString( 'data-wpr-ac="start"', $html );
		$this->assertStringContainsString( 'data-wpr-ac="refresh"', $html );
		$this->assertStringContainsString( 'data-wpr-ac="cancel"', $html );
		$this->assertStringContainsString( 'more than 1 hour', $html );
		$this->assertStringContainsString( 'deactivate WP Rocket', $html );
		$this->assertStringContainsString( 'Pages to test: 1', $html );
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
		$this->assertStringContainsString( 'action=rocket_auto_config_log', $html );
	}

	public function testShouldNotPrintAnyPasswordOrLicenseKey() {
		$html = strtolower( $this->html( $this->block( true ) ) );

		$this->assertStringNotContainsString( 'application_password', $html );
		$this->assertStringNotContainsString( 'consumer_key', $html );
		$this->assertStringNotContainsString( 'consumer_email', $html );
	}
}
