<?php

namespace WP_Rocket\Tests\Unit\inc\Engine\Media\Lazyload\CSS\Subscriber;

use ReflectionMethod;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\Media\Lazyload\CSS\Subscriber::get_mapping_file_url
 */
class TestGetMappingFileUrl extends TestCase {

	use SubscriberTrait;

	public function set_up() {
		$this->init_subscriber();
	}

	/**
	 * @dataProvider urls
	 */
	public function testShouldIgnoreQueryAndFragment( $url ) {
		$method = new ReflectionMethod( $this->subscriber, 'get_mapping_file_url' );
		$method->setAccessible( true );

		$this->assertSame( 'http://example.org/style.css.json', $method->invoke( $this->subscriber, $url ) );
	}

	public function urls() {
		return [
			'plain'              => [ 'http://example.org/style.css' ],
			'query'              => [ 'http://example.org/style.css?ver=1' ],
			'fragment'           => [ 'http://example.org/style.css#theme' ],
			'query and fragment' => [ 'http://example.org/style.css?ver=1#theme' ],
		];
	}
}
