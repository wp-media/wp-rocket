<?php

return [
	'unset' => [
		'config'   => [
			'url' => null,
		],
		'expected' => '',
	],
	'empty' => [
		'config'   => [
			'url' => '',
		],
		'expected' => '',
	],
	'not a string' => [
		'config'   => [
			'url' => 123,
		],
		'expected' => '',
	],
	'http address' => [
		'config'   => [
			'url' => 'http://service.example.com',
		],
		'expected' => '',
	],
	'no scheme' => [
		'config'   => [
			'url' => 'service.example.com',
		],
		'expected' => '',
	],
	'credentials in url' => [
		'config'   => [
			'url' => 'https://user:pass@service.example.com',
		],
		'expected' => '',
	],
	'valid https' => [
		'config'   => [
			'url' => 'https://service.example.com',
		],
		'expected' => 'https://service.example.com',
	],
	'valid with a port' => [
		'config'   => [
			'url' => 'https://service.example.com:8443',
		],
		'expected' => 'https://service.example.com:8443',
	],
	'trailing slash' => [
		'config'   => [
			'url' => 'https://service.example.com/',
		],
		'expected' => 'https://service.example.com',
	],
	'with a path' => [
		'config'   => [
			'url' => 'https://service.example.com/api/',
		],
		'expected' => 'https://service.example.com/api',
	],
	'query and fragment' => [
		'config'   => [
			'url' => 'https://service.example.com:8443/api?x=1#top',
		],
		'expected' => 'https://service.example.com:8443/api',
	],
];
