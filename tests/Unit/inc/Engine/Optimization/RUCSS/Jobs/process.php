<?php

namespace WP_Rocket\Tests\Unit\inc\Engine\Optimization\RUCSS\Jobs;

use Brain\Monkey\Filters;
use Mockery;
use WP_Rocket\Admin\Options_Data;
use WP_Rocket\Engine\Common\Context\ContextInterface;
use WP_Rocket\Engine\Optimization\RUCSS\Controller\Filesystem;
use WP_Rocket\Engine\Optimization\RUCSS\Database\Queries\UsedCSS;
use WP_Rocket\Engine\Optimization\RUCSS\Database\Row\UsedCSS as UsedCSS_Row;
use WP_Rocket\Engine\Optimization\RUCSS\Jobs\Manager;
use WP_Rocket\Tests\Unit\HasLoggerTrait;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\Optimization\RUCSS\Jobs\Manager::process
 */
class Test_process extends TestCase {
	use HasLoggerTrait;

	protected $query;

	protected $filesystem;

	protected $manager;

	public function set_up() {
		parent::set_up();

		$this->query      = $this->createPartialMock( UsedCSS::class, [ 'make_status_failed', 'make_status_completed' ] );
		$this->filesystem = Mockery::mock( Filesystem::class );
		$context          = Mockery::mock( ContextInterface::class );
		$context->shouldReceive( 'is_allowed' )->andReturn( true );
		$this->manager = new Manager( $this->query, $this->filesystem, $context, Mockery::mock( Options_Data::class ) );
		$this->set_logger( $this->manager );
	}

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldDoAsExpected( $config, $expected ) {
		Filters\expectApplied( 'rocket_min_rucss_size' )->andReturn( $config['min_size'] );

		$failed    = [];
		$completed = [];

		$this->query->method( 'make_status_failed' )->willReturnCallback(
			function ( $url, $is_mobile ) use ( &$failed ) {
				$failed[] = [ $url, $is_mobile ];
				return true;
			}
		);
		$this->query->method( 'make_status_completed' )->willReturnCallback(
			function ( $url, $is_mobile ) use ( &$completed ) {
				$completed[] = [ $url, $is_mobile ];
				return true;
			}
		);
		$this->filesystem->shouldReceive( 'write_used_css' )->times( count( $expected['completed'] ) )->andReturn( true );

		foreach ( $config['jobs'] as $job_details ) {
			$row_details = new UsedCSS_Row(
				[
					'url'       => $job_details['url'],
					'is_mobile' => false,
					'status'    => 'in-progress',
				]
			);

			$this->manager->validate_and_fail( $job_details, $row_details, 'all' );
			$this->manager->process( $job_details, $row_details, 'all' );
		}

		$this->assertSame(
			array_map( fn( $url ) => [ $url, false ], $expected['failed'] ),
			$failed
		);
		$this->assertSame(
			array_map( fn( $url ) => [ $url, false ], $expected['completed'] ),
			$completed
		);
	}
}
