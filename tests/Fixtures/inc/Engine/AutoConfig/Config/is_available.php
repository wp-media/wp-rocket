<?php

return [
	'multisite not network-wide'                        => [
		'config'   => [
			'multisite'      => true,
			'network_active' => false,
			'url'            => 'https://service.example.com',
		],
		'expected' => false,
	],
	'multisite network-wide'                            => [
		'config'   => [
			'multisite'      => true,
			'network_active' => true,
			'url'            => 'https://service.example.com',
		],
		'expected' => true,
	],
	'old WordPress'                                     => [
		'config'   => [
			'has_ability' => false,
			'url'         => 'https://service.example.com',
		],
		'expected' => false,
	],
	'no https'                                          => [
		'config'   => [
			'app_passwords' => false,
			'ssl'           => false,
			'url'           => 'https://service.example.com',
		],
		'expected' => false,
	],
	'app passwords disabled'                            => [
		'config'   => [
			'app_passwords' => false,
			'ssl'           => true,
			'url'           => 'https://service.example.com',
		],
		'expected' => false,
	],
	'plain permalinks'                                  => [
		'config'   => [
			'permalinks' => '',
			'url'        => 'https://service.example.com',
		],
		'expected' => false,
	],
	'no address'                                        => [
		'config'   => [
			'url' => null,
		],
		'expected' => false,
	],
	'http address'                                      => [
		'config'   => [
			'url' => 'http://service.example.com',
		],
		'expected' => false,
	],
	'everything fine'                                   => [
		'config'   => [
			'url' => 'https://service.example.com',
		],
		'expected' => true,
	],
	'licence not entitled'                              => [
		'config'   => [
			'entitled' => false,
			'url'      => 'https://service.example.com',
		],
		'expected' => false,
	],
	'licence not entitled comes before the site checks' => [
		'config'   => [
			'entitled'    => false,
			'has_ability' => false,
			'permalinks'  => '',
			'url'         => 'https://service.example.com',
		],
		'expected' => false,
	],
	'licence not entitled but forced for testing'       => [
		'config'   => [
			'entitled'       => false,
			'force_entitled' => true,
			'url'            => 'https://service.example.com',
		],
		'expected' => true,
	],
	'forcing needs boolean true'                        => [
		'config'   => [
			'entitled'       => false,
			'force_entitled' => '1',
			'url'            => 'https://service.example.com',
		],
		'expected' => false,
	],
	'forcing does not skip the site checks'             => [
		'config'   => [
			'entitled'       => false,
			'force_entitled' => true,
			'has_ability'    => false,
			'url'            => 'https://service.example.com',
		],
		'expected' => false,
	],
];
