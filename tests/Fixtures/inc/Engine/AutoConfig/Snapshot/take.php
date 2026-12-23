<?php

$ref      = '0f8fad5b-d9cb-469f-a165-70867728950e';
$settings = [
	'lazyload'          => 1,
	'minify_css'        => 0,
	'cache_logged_user' => 1,
	'consumer_key'      => 'SECRET-KEY',
	'consumer_email'    => 'owner@example.com',
	'cloudflare_api_key' => 'SECRET-CF',
];
$existing = [
	'ref'      => '1b9d6bcd-bbfd-4b2d-9b5d-ab8dfbbd4bed',
	'taken'    => 500,
	'values'   => [ 'lazyload' => 0 ],
	'absent'   => [],
	'attempts' => 1,
	'next_try' => 0,
];

return [
	'testShouldCopyOnlyTheAllowlistedSettingsWithoutAutoload' => [
		'config'   => [
			'settings'  => $settings,
			'allowlist' => [ 'lazyload', 'minify_css', 'delay_js' ],
			'ref'       => $ref,
			'now'       => 1000,
		],
		'expected' => [
			'result'   => true,
			'stored'   => [
				'ref'      => $ref,
				'taken'    => 1000,
				'values'   => [ 'lazyload' => 1, 'minify_css' => 0 ],
				'absent'   => [ 'delay_js' ],
				'attempts' => 0,
				'next_try' => 0,
			],
			'autoload' => false,
			'calls'    => [
				'cache_delete:options:wp_rocket_auto_config_snapshot',
				'cache_delete:options:notoptions',
				'add:wp_rocket_auto_config_snapshot',
			],
		],
	],
	'testShouldNeverCopyADenylistedSettingTheFilterAdds' => [
		'config'   => [
			'settings'  => $settings,
			'allowlist' => [ 'lazyload', 'consumer_key', 'consumer_email', 'cloudflare_api_key', 42 ],
			'ref'       => $ref,
			'now'       => 1000,
		],
		'expected' => [
			'result' => true,
			'stored' => [
				'ref'      => $ref,
				'taken'    => 1000,
				'values'   => [ 'lazyload' => 1 ],
				'absent'   => [],
				'attempts' => 0,
				'next_try' => 0,
			],
		],
	],
	'testShouldRecordTheAllowlistedSettingsMissingFromTheRowButNeverADenylistedOne' => [
		'config'   => [
			'settings'  => $settings,
			'allowlist' => [ 'lazyload', 'lazyload_css_bg_img', 'secret_key' ],
			'ref'       => $ref,
			'now'       => 1000,
		],
		'expected' => [
			'result' => true,
			'stored' => [
				'ref'      => $ref,
				'taken'    => 1000,
				'values'   => [ 'lazyload' => 1 ],
				'absent'   => [ 'lazyload_css_bg_img' ],
				'attempts' => 0,
				'next_try' => 0,
			],
		],
	],
	'testShouldNeverOverwriteACopy' => [
		'config'   => [
			'settings'  => $settings,
			'allowlist' => [ 'lazyload' ],
			'stored'    => $existing,
			'ref'       => $ref,
			'now'       => 1000,
		],
		'expected' => [
			'result' => false,
			'stored' => $existing,
		],
	],
	'testShouldRefuseAnEmptyRef' => [
		'config'   => [
			'settings'  => $settings,
			'allowlist' => [ 'lazyload' ],
			'ref'       => '',
			'now'       => 1000,
		],
		'expected' => [
			'result' => false,
			'stored' => null,
			'calls'  => [],
		],
	],
	'testShouldSkipANonStringEntryTheFilterAdds' => [
		'config'   => [
			'settings'  => $settings,
			'allowlist' => [ 'lazyload', [ 'minify_css' ], null, 7 ],
			'ref'       => $ref,
			'now'       => 1000,
		],
		'expected' => [
			'result' => true,
			'stored' => [
				'ref'      => $ref,
				'taken'    => 1000,
				'values'   => [ 'lazyload' => 1 ],
				'absent'   => [],
				'attempts' => 0,
				'next_try' => 0,
			],
		],
	],
	'testShouldRefuseWhenTheSettingsRowIsNotAnArray' => [
		'config'   => [
			'settings'  => false,
			'allowlist' => [ 'lazyload' ],
			'ref'       => $ref,
			'now'       => 1000,
		],
		'expected' => [
			'result' => false,
			'stored' => null,
		],
	],
	'testShouldRefuseWhenTheSettingsRowIsAScalar' => [
		'config'   => [
			'settings'  => 'corrupt',
			'allowlist' => [ 'lazyload' ],
			'ref'       => $ref,
			'now'       => 1000,
		],
		'expected' => [
			'result' => false,
			'stored' => null,
		],
	],
	'testShouldRefuseWhenTheSettingsRowIsEmpty' => [
		'config'   => [
			'settings'  => [],
			'allowlist' => [ 'lazyload' ],
			'ref'       => $ref,
			'now'       => 1000,
		],
		'expected' => [
			'result' => false,
			'stored' => null,
		],
	],
];
