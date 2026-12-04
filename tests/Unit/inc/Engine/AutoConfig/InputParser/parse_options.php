<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\InputParser;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\InputParser::parse_options
 *
 * @group AutoConfig
 */
class ParseOptions extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->assertParsed( $this->parser->parse_options( $config['text'] ), $expected );
	}
}
