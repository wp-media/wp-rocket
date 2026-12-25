<?php
return [
	'testCallActionWhenPreloaded' => [
		'config' => [
			'regexes' => [],
			'manual_preload' => true,
			'links' => [
				[
					'url' => 'http://example.org',
					'status' => 'in-progress',
				],
			],
			'is_preloaded' => true,
		],
		'expected' => [
			'url' => 'http://example.org',
			'exists' => true,
			'links' => [
				[
					'url' => 'http://example.org',
					'status' => 'completed',
				],
			]
		]
	],
	'testNoCallActionWhenNotPreloaded' => [
		'config' => [
			'regexes' => [],
			'manual_preload' => true,
			'links' => [
				[
					'url' => 'http://example.org',
					'status' => 'in-progress',
				],
			],
			'is_preloaded' => false,
		],
		'expected' => [
			'url' => 'http://example.org',
			'exists' => true,
			'links' => [
				[
					'url' => 'http://example.org',
					'status' => 'completed',
				],
			]
		]
	],
	'excludedShouldDelete' => [
		'config' => [
			'regexes' => [
				'(.*)example.org(.*)'
			],
			'manual_preload' => true,
			'links' => [
				[
					'url' => 'http://example.org',
					'status' => 'in-progress',
				],
			],
			'is_preloaded' => false,
		],
		'expected' => [
			'url' => 'http://example.org',
			'exists' => false,
			'links' => [
				[
					'url' => 'http://example.org',
				],
			]
		]
	],
	'testShouldBailOutWHenPreloadDisabled' => [
		'config' => [
			'regexes' => [],
			'manual_preload' => false,
			'links' => [
			],
			'is_preloaded' => false,
		],
		'expected' => [
			'url' => 'http://example.org',
			'exists' => false,
			'links' => [
				[
					'url' => 'http://example.org',
				],
			],
		],
	],
	'shouldStoreRequestPath' => [
		'config' => [
			'regexes' => [],
			'manual_preload' => true,
			'request' => 'category/news',
			'links' => [],
			'is_preloaded' => true,
		],
		'expected' => [
			'exists' => true,
			'links' => [
				[
					'url' => 'http://example.org/category/news',
					'status' => 'completed',
				],
			],
		],
	],
	'shouldNotStoreEncodedDotSegments' => [
		'config' => [
			'regexes' => [],
			'manual_preload' => true,
			'request' => 'category/my-account/k=1&b=2/../../../(wf-poc-marker.php)$,*(uncategorized)*',
			'links' => [],
			'is_preloaded' => false,
		],
		'expected' => [
			'exists' => false,
			'links' => [
				[
					'url' => 'http://example.org/category/my-account/k=1&b=2%2F..%2F..%2F..%2F%28wf-poc-marker.php%29%24%2C%2A%28uncategorized%29%2A',
				],
				// No row at all.
				[],
			],
		],
	],
	'shouldNotStoreDoubleEncodedDotSegments' => [
		'config' => [
			'regexes' => [],
			'manual_preload' => true,
			'request' => 'category/news/%252e%252e/%252e%252e',
			'links' => [],
			'is_preloaded' => false,
		],
		'expected' => [
			'exists' => false,
			'links' => [
				[
					'url' => 'http://example.org/category/news/%252e%252e/%252e%252e',
				],
				// No row at all.
				[],
			],
		],
	],
	'shouldNotStoreWildcard' => [
		'config' => [
			'regexes' => [],
			'manual_preload' => true,
			'request' => 'category/news/index(.*).html',
			'links' => [],
			'is_preloaded' => false,
		],
		'expected' => [
			'exists' => false,
			'links' => [
				[
					'url' => 'http://example.org/category/news/index(.*).html',
				],
				// No row at all.
				[],
			],
		],
	],
];
