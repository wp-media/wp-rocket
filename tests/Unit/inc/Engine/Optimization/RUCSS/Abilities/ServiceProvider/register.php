<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\Optimization\RUCSS\Abilities\ServiceProvider;

use Mockery;
use WP_Rocket\Admin\Options_Data;
use WP_Rocket\Dependencies\League\Container\Container;
use WP_Rocket\Engine\Abilities\Context as AbilitiesContext;
use WP_Rocket\Engine\AutoConfig\CallerGuard;
use WP_Rocket\Engine\Common\JobManager\JobProcessor;
use WP_Rocket\Engine\Optimization\RUCSS\Abilities\FastLane;
use WP_Rocket\Engine\Optimization\RUCSS\Abilities\RowUrlResolver;
use WP_Rocket\Engine\Optimization\RUCSS\Abilities\RowWriter;
use WP_Rocket\Engine\Optimization\RUCSS\Abilities\ServiceProvider;
use WP_Rocket\Engine\Optimization\RUCSS\Abilities\Subscriber;
use WP_Rocket\Engine\Optimization\RUCSS\Abilities\SyncClient;
use WP_Rocket\Engine\Optimization\RUCSS\Abilities\SyncResponseParser;
use WP_Rocket\Engine\Optimization\RUCSS\Abilities\TimeBudget;
use WP_Rocket\Engine\Optimization\RUCSS\Controller\Filesystem;
use WP_Rocket\Engine\Optimization\RUCSS\Database\Queries\UsedCSS as UsedCSS_Query;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\Optimization\RUCSS\Abilities\ServiceProvider::register
 *
 * @group RUCSS
 * @group Abilities
 * @group RUCSSFastLane
 */
class Test_Register extends TestCase {
	public function testShouldRegisterTheServicesWithAFreshManagerPerCall() {
		$container = new Container();
		$container->add( 'options', Mockery::mock( Options_Data::class ) );
		$container->add( 'rucss_used_css_query', $this->createMock( UsedCSS_Query::class ) );
		$container->add( 'rucss_filesystem', Mockery::mock( Filesystem::class ) );
		$container->add( 'job_processor', Mockery::mock( JobProcessor::class ) );
		$container->add( 'auto_config_caller_guard', Mockery::mock( CallerGuard::class ) );
		$container->add( 'abilities_context', Mockery::mock( AbilitiesContext::class ) );
		$container->add(
			'rucss_manager',
			static function () {
				return new \stdClass();
			}
		);

		$provider = new ServiceProvider();
		$provider->setContainer( $container );
		$provider->register();

		$factory = $container->get( 'rucss_abilities_manager_factory' );

		$this->assertIsCallable( $factory );
		$this->assertNotSame( $factory(), $factory(), 'Each call gives a new Manager.' );
		$this->assertInstanceOf( SyncClient::class, $container->get( 'rucss_abilities_sync_client' ) );
		$this->assertInstanceOf( SyncResponseParser::class, $container->get( 'rucss_abilities_sync_response_parser' ) );
		$this->assertInstanceOf( RowUrlResolver::class, $container->get( 'rucss_abilities_row_url_resolver' ) );
		$this->assertInstanceOf( TimeBudget::class, $container->get( 'rucss_abilities_time_budget' ) );
		$this->assertInstanceOf( RowWriter::class, $container->get( 'rucss_abilities_row_writer' ) );
		$this->assertInstanceOf( FastLane::class, $container->get( 'rucss_abilities_fast_lane' ) );
		$this->assertInstanceOf( Subscriber::class, $container->get( 'rucss_abilities_subscriber' ) );
		$this->assertSame( $container->get( 'rucss_abilities_fast_lane' ), $container->get( 'rucss_abilities_fast_lane' ) );
		$this->assertSame( $container->get( 'rucss_abilities_row_writer' ), $container->get( 'rucss_abilities_row_writer' ) );
		$this->assertTrue( $provider->provides( 'rucss_abilities_subscriber' ) );
		$this->assertFalse( $provider->provides( 'rucss_manager' ) );
	}
}
