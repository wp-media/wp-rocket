<?php

return [
	'unset' => [
		'config'   => [
			'url' => null,
		],
		'expected' => [
			'url'  => '',
			'logs' => 0,
		],
	],
	'empty' => [
		'config'   => [
			'url' => '',
		],
		'expected' => [
			'url'  => '',
			'logs' => 0,
		],
	],
	'not a string' => [
		'config'   => [
			'url' => 123,
		],
		'expected' => [
			'url'  => '',
			'logs' => 1,
		],
	],
	'http address' => [
		'config'   => [
			'url' => 'http://service.example.com',
		],
		'expected' => [
			'url'  => '',
			'logs' => 1,
		],
	],
	'no scheme' => [
		'config'   => [
			'url' => 'service.example.com',
		],
		'expected' => [
			'url'  => '',
			'logs' => 1,
		],
	],
	'credentials in url' => [
		'config'   => [
			'url' => 'https://user:pass@service.example.com',
		],
		'expected' => [
			'url'  => '',
			'logs' => 1,
		],
	],
	'valid https' => [
		'config'   => [
			'url' => 'https://service.example.com',
		],
		'expected' => [
			'url'  => 'https://service.example.com',
			'logs' => 0,
		],
	],
	'valid with a port' => [
		'config'   => [
			'url' => 'https://service.example.com:8443',
		],
		'expected' => [
			'url'  => 'https://service.example.com:8443',
			'logs' => 0,
		],
	],
	'trailing slash' => [
		'config'   => [
			'url' => 'https://service.example.com/',
		],
		'expected' => [
			'url'  => 'https://service.example.com',
			'logs' => 0,
		],
	],
	'with a path' => [
		'config'   => [
			'url' => 'https://service.example.com/api/',
		],
		'expected' => [
			'url'  => 'https://service.example.com/api',
			'logs' => 0,
		],
	],
	'query and fragment' => [
		'config'   => [
			'url' => 'https://service.example.com:8443/api?x=1#top',
		],
		'expected' => [
			'url'  => 'https://service.example.com:8443/api',
			'logs' => 0,
		],
	],
	'unparseable' => [
		'config'   => [
			'url' => 'https:///',
		],
		'expected' => [
			'url'  => '',
			'logs' => 1,
		],
	],
];
