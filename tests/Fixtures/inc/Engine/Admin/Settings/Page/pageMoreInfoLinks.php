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

return [
	'renderedPageConvertsEveryMoreInfoLink' => [
		'config'   => [
			'http' => [
				'https://rocketcdn.me/api/pricing' => $pricing,
			],
		],
		'expected' => [
			'contains'     => [
				'&gt; &#039;Combine JavaScript files&#039;"',
				'&gt; &#039;Fallback critical CSS&#039;"',
				'data-wpr_track_button="Documentation Link"',
			],
			'not_contains' => [
				'data-wpr-more-info',
				'data-wap-prompt="I need help with &#039;&#039;',
				'Enable Minify JavaScript files to select&#039;',
			],
		],
	],
];
