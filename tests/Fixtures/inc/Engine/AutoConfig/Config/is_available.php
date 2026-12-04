<?php

return [
	'multisite not network-wide' => [
		'config'   => [
			'url'            => 'https://service.example.com',
			'library_reason' => 'multisite',
			'has_adapter'    => true,
		],
		'expected' => false,
	],
	'no https' => [
		'config'   => [
			'url'            => 'https://service.example.com',
			'library_reason' => 'https',
			'has_adapter'    => true,
		],
		'expected' => false,
	],
	'app passwords disabled' => [
		'config'   => [
			'url'            => 'https://service.example.com',
			'library_reason' => 'disabled',
			'has_adapter'    => true,
		],
		'expected' => false,
	],
	'no mcp adapter' => [
		'config'   => [
			'url'            => 'https://service.example.com',
			'library_reason' => '',
			'has_adapter'    => false,
		],
		'expected' => false,
	],
	'no address' => [
		'config'   => [
			'url'            => null,
			'library_reason' => '',
			'has_adapter'    => true,
		],
		'expected' => false,
	],
	'http address' => [
		'config'   => [
			'url'            => 'http://service.example.com',
			'library_reason' => '',
			'has_adapter'    => true,
		],
		'expected' => false,
	],
	'everything fine' => [
		'config'   => [
			'url'            => 'https://service.example.com',
			'library_reason' => '',
			'has_adapter'    => true,
		],
		'expected' => true,
	],
];
