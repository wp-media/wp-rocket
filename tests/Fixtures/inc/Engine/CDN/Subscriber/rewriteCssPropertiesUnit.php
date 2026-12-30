<?php

return [
	'test_data' => [
		'shouldRewriteWithoutActiveSubscription' => [
			'config'   => [
				'cdn_enabled'    => 1,
				'driver_returns' => true,
				'rewrite_filter' => true,
			],
			'expected' => [
				'css' => 'rewritten',
			],
		],
		'shouldReturnOriginalWhenCdnIsDisabled' => [
			'config'   => [
				'cdn_enabled'    => 0,
				'driver_returns' => true,
				'rewrite_filter' => true,
			],
			'expected' => [
				'css' => 'original',
			],
		],
		'shouldReturnOriginalWhenDriverReturnsFalse' => [
			'config'   => [
				'cdn_enabled'    => 1,
				'driver_returns' => false,
				'rewrite_filter' => true,
			],
			'expected' => [
				'css' => 'original',
			],
		],
		'shouldReturnOriginalWhenFilterIsFalse' => [
			'config'   => [
				'cdn_enabled'    => 1,
				'driver_returns' => true,
				'rewrite_filter' => false,
			],
			'expected' => [
				'css' => 'original',
			],
		],
	],
];
