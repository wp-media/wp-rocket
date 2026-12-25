<?php

namespace WP_Rocket\Tests\Unit\inc\functions;

use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering ::_rocket_is_path_inside
 * @uses  ::_rocket_has_dot_segment
 *
 * @group Functions
 * @group Files
 */
class Test__RocketIsPathInside extends TestCase {
	/**
	 * Temporary directory on the real filesystem, so realpath() resolves.
	 *
	 * @var string
	 */
	private $root;

	protected function setUp(): void {
		parent::setUp();

		$this->root = sys_get_temp_dir() . '/wpr-is-path-inside-' . uniqid();

		mkdir( $this->root . '/cache/wp-rocket/example.org', 0777, true );
		mkdir( $this->root . '/cache-other' );
		mkdir( $this->root . '/outside' );
		symlink( $this->root . '/cache', $this->root . '/link' );
		symlink( $this->root . '/outside', $this->root . '/cache/escape' );
	}

	protected function tearDown(): void {
		unlink( $this->root . '/link' );
		unlink( $this->root . '/cache/escape' );
		rmdir( $this->root . '/cache/wp-rocket/example.org' );
		rmdir( $this->root . '/cache/wp-rocket' );
		rmdir( $this->root . '/cache' );
		rmdir( $this->root . '/cache-other' );
		rmdir( $this->root . '/outside' );
		rmdir( $this->root );

		parent::tearDown();
	}

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$base = '' === $config['base'] ? '' : $this->root . '/' . $config['base'];

		$this->assertSame( $expected, _rocket_is_path_inside( $this->root . '/' . $config['path'], $base, $config['resolve_links'] ?? true ) );
	}
}
