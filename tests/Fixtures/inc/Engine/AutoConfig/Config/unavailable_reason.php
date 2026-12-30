<?php

return [
	'multisite not network-wide'                        => [
		'config'   => [
			'multisite'      => true,
			'network_active' => false,
			'url'            => 'https://service.example.com',
		],
		'expected' => 'network-activated',
	],
	'old WordPress'                                     => [
		'config'   => [
			'has_ability' => false,
			'url'         => 'https://service.example.com',
		],
		'expected' => 'WordPress 6.9 or later',
	],
	'no https'                                          => [
		'config'   => [
			'app_passwords' => false,
			'ssl'           => false,
			'url'           => 'https://service.example.com',
		],
		'expected' => 'requires HTTPS',
	],
	'app passwords disabled'                            => [
		'config'   => [
			'app_passwords' => false,
			'ssl'           => true,
			'url'           => 'https://service.example.com',
		],
		'expected' => 'disabled',
	],
	'plain permalinks'                                  => [
		'config'   => [
			'permalinks' => '',
			'url'        => 'https://service.example.com',
		],
		'expected' => 'pretty permalinks',
	],
	'licence not entitled'                              => [
		'config'   => [
			'entitled' => false,
			'url'      => 'https://service.example.com',
		],
		'expected' => 'reseller',
	],
	'licence not entitled comes before the site checks' => [
		'config'   => [
			'entitled'      => false,
			'app_passwords' => false,
			'ssl'           => false,
			'has_ability'   => false,
			'url'           => 'https://service.example.com',
		],
		'expected' => 'reseller',
	],
	'old WordPress comes before the https check'        => [
		'config'   => [
			'has_ability'   => false,
			'app_passwords' => false,
			'ssl'           => false,
			'url'           => 'https://service.example.com',
		],
		'expected' => 'WordPress 6.9 or later',
	],
	'https comes before the permalinks check'           => [
		'config'   => [
			'app_passwords' => false,
			'ssl'           => false,
			'permalinks'    => '',
			'url'           => 'https://service.example.com',
		],
		'expected' => 'requires HTTPS',
	],
	'multisite comes before the WordPress version'      => [
		'config'   => [
			'multisite'      => true,
			'network_active' => false,
			'has_ability'    => false,
			'url'            => 'https://service.example.com',
		],
		'expected' => 'network-activated',
	],
];
