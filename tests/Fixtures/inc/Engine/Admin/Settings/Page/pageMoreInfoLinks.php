<?php

// The RocketCDN section asks for the pricing when it is not cached.
$pricing = [
	'response' => [
		'code'    => 200,
		'message' => 'OK',
	],
	'body'     => wp_json_encode(
		[
			'id'                       => 1,
			'is_discount_active'       => false,
			'monthly_price'            => 7.99,
			'annual_price'             => 79.99,
			'discounted_price_monthly' => 7.99,
			'discounted_price_yearly'  => 79.99,
			'discount_campaign_name'   => '',
			'end_date'                 => '2030-01-01T00:00:00Z',
			'is_active'                => true,
		]
	),
];

$prompt = function ( string $page, string $feature ): string {
	return 'data-wap-prompt="I need help with &#039;' . $page . '&#039; &gt; &#039;' . $feature . '&#039;"';
};

$common_contains = [
	$prompt( 'Cache Rules', 'Cache Lifespan' ) . ' data-wpr_track_button="Documentation Link" data-wpr_track_context="General" target="_blank">Why?</a>',
	$prompt( 'Cache Rules', 'Cache Query String(s)' ),
	$prompt( 'Cache Rules', 'User Cache' ),
	$prompt( 'Add-ons', 'Varnish' ),
	$prompt( 'Tools', 'MCP Server' ),
	'&gt; &#039;Combine JavaScript files&#039;"',
	'&gt; &#039;Fallback critical CSS&#039;"',
	'data-wpr_track_button="Documentation Link"',
];

$common_not_contains = [
	'data-wpr-more-info',
	'&gt; &#039;Specify time after which',
	'data-wap-prompt="I need help with &#039;&#039;',
	'Enable Minify JavaScript files to select&#039;',
];

return [
	'renderedPageOnALocalEnvironment' => [
		'config'   => [
			'environment' => 'local',
			'http'        => [
				'https://rocketcdn.me/api/pricing' => $pricing,
			],
		],
		'expected' => [
			'contains'     => array_merge( $common_contains, [ $prompt( 'WP Rocket', 'Optimize CSS Delivery' ) ] ),
			'not_contains' => $common_not_contains,
		],
	],
	'renderedPageOnAProductionEnvironment' => [
		'config'   => [
			'environment' => 'production',
			'http'        => [
				'https://rocketcdn.me/api/pricing' => $pricing,
			],
		],
		'expected' => [
			'contains'     => $common_contains,
			'not_contains' => array_merge( $common_not_contains, [ $prompt( 'WP Rocket', 'Optimize CSS Delivery' ) ] ),
		],
	],
	'renderedPageWhenRocketcdnPricingFails' => [
		'config'   => [
			'environment' => 'production',
			'home_url'    => 'https://example.org',
			'http'        => [
				'https://rocketcdn.me/api/pricing' => [
					'response' => [
						'code'    => 500,
						'message' => 'Internal Server Error',
					],
					'body'     => '',
				],
			],
		],
		'expected' => [
			'contains'     => array_merge( $common_contains, [ $prompt( 'Content Delivery', 'RocketCDN' ) . ' data-wpr_track_button="Documentation Link" data-wpr_track_context="General" rel="noopener noreferrer" target="_blank">More Info</a>' ] ),
			'not_contains' => array_merge( $common_not_contains, [ 'data-beacon-article="60ddc72d9e87cb3d01249270"' ] ),
		],
	],
];
