<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\InputParser;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\InputParser::normalize_site_url
 *
 * @group AutoConfig
 */
class NormalizeSiteUrl extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->assertSame( $expected, $this->parser->normalize_site_url( $config['url'], $config['home'] ) );
	}
}
