<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\InputParser;

use Brain\Monkey\Functions;
use WP_Rocket\Engine\AutoConfig\InputParser;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\InputParser
 *
 * @group AutoConfig
 */
class TestParse extends TestCase {
	private $parser;

	public function set_up() {
		parent::set_up();

		Functions\when( '__' )->returnArg();
		Functions\when( 'wp_parse_url' )->alias( 'parse_url' );

		$this->parser = new InputParser();
	}

	public function testOptionsShouldSplitOnCommasSpacesAndNewLinesAndKeepTheCase() {
		$result = $this->parser->parse_options( "minify_css, Delay_JS\nlazyload  lazyload\r\n,remove_unused_css" );

		$this->assertSame( '', $result['error'] );
		$this->assertSame( [ 'minify_css', 'Delay_JS', 'lazyload', 'remove_unused_css' ], $result['values'] );
	}

	public function testAnEmptyOptionsFieldShouldGiveNoOptions() {
		$this->assertSame( [], $this->parser->parse_options( " \n , " )['values'] );
		$this->assertSame( '', $this->parser->parse_options( '' )['error'] );
	}

	public function testTooManyOptionsShouldBeRefused() {
		$names = [];
		for ( $i = 0; $i <= InputParser::MAX_OPTIONS; $i++ ) {
			$names[] = 'option_' . $i;
		}

		$result = $this->parser->parse_options( implode( ' ', $names ) );

		$this->assertNotSame( '', $result['error'] );
		$this->assertSame( [], $result['values'] );
		$this->assertSame( '', $this->parser->parse_options( implode( ' ', array_slice( $names, 0, InputParser::MAX_OPTIONS ) ) )['error'] );
	}

	public function testALongOptionNameShouldBeRefused() {
		$this->assertNotSame( '', $this->parser->parse_options( str_repeat( 'a', 101 ) )['error'] );
		$this->assertSame( '', $this->parser->parse_options( str_repeat( 'a', 100 ) )['error'] );
	}

	public function testAnEmptyPagesFieldShouldGiveNoPage() {
		$result = $this->parser->parse_pages( " \n\n ", 'https://example.com' );

		$this->assertSame( [ 'values' => [], 'error' => '' ], $result );
	}

	public function pagesProvider() {
		return [
			'path'                    => [ "/about/", 'https://example.com', [ 'https://example.com/about/' ] ],
			'path on a subdirectory'  => [ "/about/", 'https://example.com/blog', [ 'https://example.com/blog/about/' ] ],
			'path with a query'       => [ "/shop/?page=2#top", 'https://example.com', [ 'https://example.com/shop/?page=2' ] ],
			'full url'                => [ 'https://example.com/contact/', 'https://example.com', [ 'https://example.com/contact/' ] ],
			'host in upper case'      => [ 'https://EXAMPLE.com/Contact/', 'https://example.com', [ 'https://example.com/Contact/' ] ],
			'protocol relative'       => [ '//example.com/team/', 'https://example.com', [ 'https://example.com/team/' ] ],
			'fragment dropped'        => [ 'https://example.com/faq/#q1', 'https://example.com', [ 'https://example.com/faq/' ] ],
			'encoded path kept'       => [ '/caf%C3%A9/', 'https://example.com', [ 'https://example.com/caf%C3%A9/' ] ],
			'default port is no port' => [ 'https://example.com:443/a/', 'https://example.com', [ 'https://example.com/a/' ] ],
			'default port on home'    => [ '/a/', 'https://example.com:443', [ 'https://example.com/a/' ] ],
			'full url in subdir'      => [ 'https://example.com/blog/about/', 'https://example.com/blog', [ 'https://example.com/blog/about/' ] ],
			'port kept'               => [ '/a/', 'https://example.com:8443', [ 'https://example.com:8443/a/' ] ],
			'duplicates'              => [ "/a\n/a/\nhttps://example.com/a/", 'https://example.com', [ 'https://example.com/a' ] ], // The first spelling is kept.
			'subdirectory twice'      => [ '/blog/about/', 'https://example.com/blog', [ 'https://example.com/blog/blog/about/' ] ], // A path is always resolved against the site address.
			'homepage dropped'        => [ "/\nhttps://example.com\nhttps://example.com/", 'https://example.com', [] ],
			'homepage of subdir'      => [ "/blog/\n/blog", 'https://example.com', [ 'https://example.com/blog/' ] ],
			'blank lines'             => [ "\n/a/\n\n/b/\n", 'https://example.com', [ 'https://example.com/a/', 'https://example.com/b/' ] ],
		];
	}

	/**
	 * @dataProvider pagesProvider
	 */
	public function testPagesShouldBeNormalised( $text, $home, $expected ) {
		$result = $this->parser->parse_pages( $text, $home );

		$this->assertSame( '', $result['error'] );
		$this->assertSame( $expected, $result['values'] );
	}

	public function refusedProvider() {
		return [
			'another host'      => [ 'https://other.com/a/' ],
			'www is another'    => [ 'https://www.example.com/a/' ],
			'another port'      => [ 'https://example.com:8080/a/' ],
			'user and password' => [ 'https://user:pass@example.com/a/' ],
			'http on an https site' => [ 'http://example.com/a/' ],
			'control character' => [ "/a/\x1b[31m" ],
			'null byte'         => [ "/a\0b/" ],
			'tab inside'        => [ "/a/\tb/" ],
			'ftp'               => [ 'ftp://example.com/a/' ],
			'javascript'        => [ 'javascript:alert(1)' ],
			'relative'          => [ 'about/' ],
			'a word'            => [ 'about' ],
			'too long'          => [ '/' . str_repeat( 'a', 2001 ) ],
		];
	}

	/**
	 * @dataProvider refusedProvider
	 */
	public function testAPageLineThatIsNotAllowedShouldBeRefusedWithItsLineNumber( $line ) {
		$result = $this->parser->parse_pages( "/fine/\n" . $line, 'https://example.com' );

		$this->assertSame( [], $result['values'] );
		$this->assertStringContainsString( 'Pages, line 2', $result['error'] );
	}

	public function outsideSubdirectoryProvider() {
		return [
			'another path'      => [ 'https://example.com/other/' ],
			'same start'        => [ 'https://example.com/blogger/' ],
			'root'              => [ 'https://example.com/about/' ],
		];
	}

	/**
	 * @dataProvider outsideSubdirectoryProvider
	 */
	public function testAFullAddressOutsideTheSubdirectoryShouldBeRefused( $line ) {
		$result = $this->parser->parse_pages( $line, 'https://example.com/blog' );

		$this->assertSame( [], $result['values'] );
		$this->assertStringContainsString( 'Pages, line 1', $result['error'] );
	}

	public function testAnOptionNameWithAControlCharacterShouldBeRefused() {
		$result = $this->parser->parse_options( "emoji, lazy\x1bload" );

		$this->assertSame( [], $result['values'] );
		$this->assertNotSame( '', $result['error'] );
	}

	public function testMoreThanThreePagesShouldBeRefused() {
		$result = $this->parser->parse_pages( "/a/\n/b/\n/c/\n/d/", 'https://example.com' );

		$this->assertNotSame( '', $result['error'] );
		$this->assertSame( [], $result['values'] );
		$this->assertCount( 3, $this->parser->parse_pages( "/a/\n/b/\n/c/\n/a/\n/", 'https://example.com' )['values'] );
	}

	public function testAnUnreadableSiteAddressShouldBeRefused() {
		$this->assertNotSame( '', $this->parser->parse_pages( '/a/', 'not an address' )['error'] );
	}
}
