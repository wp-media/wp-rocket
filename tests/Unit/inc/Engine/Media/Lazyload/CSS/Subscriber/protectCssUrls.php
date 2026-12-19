<?php

namespace WP_Rocket\Tests\Unit\inc\Engine\Media\Lazyload\CSS\Subscriber;

use ReflectionMethod;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\Media\Lazyload\CSS\Subscriber::protect_css_urls
 */
class TestProtectCssUrls extends TestCase {

	use SubscriberTrait;

	public function set_up() {
		$this->init_subscriber();
	}

	public function testShouldOnlyProtectWholeAttributeValues() {
		$html = '<link rel="stylesheet" href="/a.css"><link rel="stylesheet" href="/a.css?v=3"><link rel=\'stylesheet\' href=\'/b.css\'><link rel=stylesheet href=/c.css>';

		$method = new ReflectionMethod( $this->subscriber, 'protect_css_urls' );
		$method->setAccessible( true );

		$protected = $method->invoke( $this->subscriber, $html, [ '/a.css', '/b.css', '/c.css' ] );
		$mapping   = $protected->get_protected_files_mapping();
		$content   = $protected->get_content();

		$this->assertStringContainsString( 'href="' . $mapping['/a.css'] . '"', $content );
		$this->assertStringContainsString( 'href="/a.css?v=3"', $content );
		$this->assertStringContainsString( "href='" . $mapping['/b.css'] . "'", $content );
		$this->assertStringContainsString( 'href=' . $mapping['/c.css'] . '>', $content );
		$this->assertSame( $html, str_replace( array_values( $mapping ), array_keys( $mapping ), $content ) );
	}
}
