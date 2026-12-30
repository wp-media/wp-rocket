<?php

namespace WP_Rocket\Tests\Integration\inc\Engine\CDN\Subscriber;

/**
 * Test class covering \WP_Rocket\Engine\CDN\Subscriber::rewrite_css_properties
 * @uses   \WP_Rocket\Engine\CDN\CDN::rewrite_css_properties
 * @uses   \WP_Rocket\Admin\Options_Data::get
 * @group  CDN
 */
class Test_RewriteCssProperties extends TestCase {
	private $cdn_type;
	private $rocketcdn_subscriber;
	private $rewrite_filter;
	private $hosting_cnames;

	public function set_up() {
		parent::set_up();

		$this->cdn_zone = [
			'all'
		];

		$this->rocketcdn_subscriber = apply_filters( 'rocket_container', null )->get( 'rocketcdn_frontend_subscriber' );
		$this->reset_rocketcdn_url();

		add_filter( 'pre_get_rocket_option_cdn', [ $this, 'return_true' ] );
		add_filter( 'pre_get_rocket_option_cdn_type', [ $this, 'filter_cdn_type' ] );
		add_filter( 'pre_get_rocket_option_cdn_cnames', [ $this, 'filter_cnames' ] );
		add_filter( 'pre_get_rocket_option_cdn_zone', [ $this, 'setCDNZone' ] );
		add_filter( 'rocket_cdn_cnames', [ $this, 'filter_hosting_cnames' ] );
		add_filter( 'do_rocket_cdn_css_properties', [ $this, 'filter_rewrite' ] );
	}

	public function tear_down() {
		remove_filter( 'pre_get_rocket_option_cdn_type', [ $this, 'filter_cdn_type' ] );
		remove_filter( 'pre_get_rocket_option_cdn_cnames', [ $this, 'filter_cnames' ] );
		remove_filter( 'rocket_cdn_cnames', [ $this, 'filter_hosting_cnames' ] );
		remove_filter( 'do_rocket_cdn_css_properties', [ $this, 'filter_rewrite' ] );
		delete_transient( 'rocketcdn_status' );
		$this->reset_rocketcdn_url();

		parent::tear_down();
	}

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldRewriteCSSProperties( $config, $expected ) {
		$this->cdn_type       = $config['cdn_type'];
		$this->cnames         = $config['cdn_cnames'];
		$this->rewrite_filter = $config['rewrite_filter'];
		$this->hosting_cnames = $config['hosting_cnames'] ?? [];

		set_transient(
			'rocketcdn_status',
			[
				'subscription_status' => $config['subscription_status'],
				'cdn_url'             => 'rocketcdn.example.org',
			]
		);

		$this->assertSame(
			$expected['css'],
			apply_filters( 'rocket_css_content', $config['css'] )
		);

		$this->assertSame(
			$expected['css'],
			apply_filters( 'rocket_usedcss_content', $config['css'] )
		);
	}

	public function filter_cdn_type() {
		return $this->cdn_type;
	}

	public function filter_hosting_cnames( $cnames ) {
		return array_merge( $cnames, $this->hosting_cnames );
	}

	public function filter_rewrite() {
		return $this->rewrite_filter;
	}

	/**
	 * A pre-filter skips FrontendSubscriber::set_cdn_cnames(), which drops the CNAMEs of an inactive RocketCDN, so call it here.
	 */
	public function filter_cnames() {
		return $this->rocketcdn_subscriber->set_cdn_cnames( $this->cnames );
	}

	/**
	 * Clears the RocketCDN URL kept for the whole request, so each scenario resolves its own.
	 */
	private function reset_rocketcdn_url() {
		$this->set_reflective_property( null, 'rocketcdn_url', $this->rocketcdn_subscriber );
	}
}
