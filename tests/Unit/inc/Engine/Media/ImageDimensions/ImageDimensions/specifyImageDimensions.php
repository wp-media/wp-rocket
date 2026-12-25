<?php

namespace WP_Rocket\Tests\Unit\inc\Engine\Media\ImageDimensions\ImageDimensions;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Admin\Options_Data;
use WP_Rocket\Engine\Media\ImageDimensions\ImageDimensions;
use WP_Rocket\Tests\Unit\FilesystemTestCase;

/**
 * Test class covering \WP_Rocket\Engine\Media\ImageDimensions\ImageDimensions::specify_image_dimensions
 * @group  ImageDimensions
 * @group  Media
 */
class Test_SpecifyImageDimensions extends FilesystemTestCase {
	protected $path_to_test_data = '/inc/Engine/Media/ImageDimensions/ImageDimensions/specifyImageDimensions.php';

	private $options;
	private $image_dimensions;

	public function setUp(): void
	{
		parent::setUp();

		$this->options = Mockery::mock( Options_Data::class );
		$this->image_dimensions = new ImageDimensions( $this->options, $this->filesystem );
	}

	public function testShouldReturnUnchangedHTMLWhenWordPressIsOlderThan63() {
		Functions\expect( 'is_wp_version_compatible' )
			->once()
			->with( '6.3' )
			->andReturn( false );
		$this->options->shouldReceive( 'get' )->never();

		$this->assertSame(
			'<img src="http://example.com/path/to/image.jpg" />',
			$this->image_dimensions->specify_image_dimensions('<img src="http://example.com/path/to/image.jpg" />')
		);
	}

	public function testShouldReturnUnchangedHTMLWhenCannotSpecifyImageDimensions() {
		Functions\when( 'is_wp_version_compatible' )->justReturn( true );
		$this->options->shouldReceive( 'get' )
		              ->once()
		              ->with( 'image_dimensions', false )
		              ->andReturn( false );

		$this->assertSame(
			'<img src="http://example.com/path/to/image.jpg" />',
			$this->image_dimensions->specify_image_dimensions('<img src="http://example.com/path/to/image.jpg" />')
		);
	}
}