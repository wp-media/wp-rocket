<?php

namespace WP_Rocket\Tests\Integration\inc\Engine\Common\PerformanceHints\Frontend\Subscriber;

use WP_Rocket\Tests\Integration\FilesystemTestCase;

/**
 * Test class covering \WP_Rocket\Engine\Common\PerformanceHints\Frontend\Subscriber::record_page_hosts
 *
 * Runs the whole rocket_buffer filter, so optimizations that rewrite the page (e.g. Google Fonts combine) run too.
 *
 * @group PerformanceHints
 */
class Test_RecordPageHosts extends FilesystemTestCase {
	protected $path_to_test_data = '/inc/Engine/Common/PerformanceHints/Frontend/Subscriber/recordPageHosts.php';

	private $minify_google_fonts = false;

	public static function set_up_before_class() {
		parent::set_up_before_class();

		self::installAtfTable();
		self::installLrcTable();
		self::installPreloadFontsTable();
		self::installPreconnectExternalDomainsTable();
	}

	public static function tear_down_after_class() {
		self::uninstallAtfTable();
		self::uninstallLrcTable();
		self::uninstallPreloadFontsTable();
		self::uninstallPreconnectDomainsTable();

		parent::tear_down_after_class();
	}

	public function set_up() {
		parent::set_up();

		add_filter( 'rocket_disable_meta_generator', '__return_true' );
		add_filter( 'pre_get_rocket_option_minify_google_fonts', [ $this, 'get_minify_google_fonts' ] );
	}

	public function tear_down() {
		remove_filter( 'rocket_disable_meta_generator', '__return_true' );
		remove_filter( 'pre_get_rocket_option_minify_google_fonts', [ $this, 'get_minify_google_fonts' ] );

		parent::tear_down();
	}

	/**
	 * @dataProvider providerTestData
	 */
	public function testShouldOutputHintsForHostsTheOriginalPageUses( $config, $expected ) {
		$this->minify_google_fonts = $config['minify_google_fonts'] ?? false;

		foreach ( $config['files'] ?? [] as $path => $contents ) {
			$this->filesystem->put_contents( 'vfs://public/' . $path, $contents );
		}

		self::addPreconnectExternalDomains( $config['row'] );

		$html = apply_filters( 'rocket_buffer', $config['html'] );

		foreach ( $expected['contains'] as $pattern ) {
			$this->assertMatchesRegularExpression( $pattern, $html );
		}

		foreach ( $expected['not_contains'] as $needle ) {
			$this->assertStringNotContainsString( $needle, $html );
		}
	}

	public function get_minify_google_fonts() {
		return $this->minify_google_fonts;
	}
}
