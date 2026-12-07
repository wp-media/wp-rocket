<?php
namespace WP_Rocket\Tests\Unit\inc\Engine\Optimization\AbstractOptimization;

use WP_Rocket\Engine\Optimization\AbstractOptimization;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\Optimization\AbstractOptimization::get_minified_file_path
 *
 * @group Optimize
 * @group Minify
 */
class Test_GetMinifiedFilePath extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnPathInsideMinifyBase( $config, $expected ) {
		$optimization = $this->getMockForAbstractClass( AbstractOptimization::class );

		$this->set_reflective_property( $config['base_path'], 'minify_base_path', $optimization );

		$this->assertSame(
			$expected,
			$this->get_reflective_method( 'get_minified_file_path', AbstractOptimization::class )->invoke( $optimization, $config['path'] )
		);
	}
}
