<?php

return [
	'unset' => [
		'config'   => [
			'url' => null,
		],
		'expected' => [ 'has_missing' => true ],
	],
	'empty' => [
		'config'   => [
			'url' => '',
		],
		'expected' => [ 'has_missing' => true ],
	],
	'not a string' => [
		'config'   => [
			'url' => 123,
		],
		'expected' => [ 'has_missing' => true ],
	],
	'http address' => [
		'config'   => [
			'url' => 'http://service.example.com',
		],
		'expected' => [ 'has_missing' => true ],
	],
	'no scheme' => [
		'config'   => [
			'url' => 'service.example.com',
		],
		'expected' => [ 'has_missing' => true ],
	],
	'credentials in url' => [
		'config'   => [
			'url' => 'https://user:pass@service.example.com',
		],
		'expected' => [ 'has_missing' => true ],
	],
	'valid https' => [
		'config'   => [
			'url' => 'https://service.example.com',
		],
		'expected' => [ 'has_missing' => false ],
	],
	'valid with a port' => [
		'config'   => [
			'url' => 'https://service.example.com:8443',
		],
		'expected' => [ 'has_missing' => false ],
	],
	'trailing slash' => [
		'config'   => [
			'url' => 'https://service.example.com/',
		],
		'expected' => [ 'has_missing' => false ],
	],
	'with a path' => [
		'config'   => [
			'url' => 'https://service.example.com/api/',
		],
		'expected' => [ 'has_missing' => false ],
	],
	'query and fragment' => [
		'config'   => [
			'url' => 'https://service.example.com:8443/api?x=1#top',
		],
		'expected' => [ 'has_missing' => false ],
	],
	'testMissingShouldNameTheConstant' => [
		'config'   => [
			'url' => null,
		],
		'expected' => [
			'has_missing' => true,
			'count'       => 1,
			'contains'    => 'WP_ROCKET_AUTOCONFIG_URL',
		],
	],
];
