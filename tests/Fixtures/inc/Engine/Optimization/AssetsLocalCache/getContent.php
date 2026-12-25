<?php

return [
	'vfs_dir' => 'public/',
	'structure' => [
		'wp-content' => [
			'cache' => [
				'min' => [
					'3rd-party' => [
						'499b3ed2a6ddcf3ffddcfb451ff19aee.css' => 'test_content',
					],
				],
			],
		],
	],
	'test_data' => [
		'testShouldReturnContentIfFoundLocally' => [
			'config' => [
				'url' => 'https://stackpath.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css',
				'file' => 'wp-content/cache/min/3rd-party/499b3ed2a6ddcf3ffddcfb451ff19aee.css',
				'extension' => 'css',
				'found' => true,
				'reject_html' => true,
				'file_written' => true,
			],
			'expected' => 'test_content',
		],
		'testShouldReturnContentIfNotFoundLocally' => [
			'config' => [
				'url' => 'https://example.org/fontawesome.min.css',
				'file' => 'wp-content/cache/min/3rd-party/ae0c3223c0b7d2aadfcb23e9996841f6.css',
				'extension' => 'css',
				'found' => false,
				'reject_html' => true,
				'file_written' => true,
				'response' => [
					'code' => 200,
					'headers' => [ 'content-type' => 'text/css' ],
					'body' => 'test_content',
				],
			],
			'expected' => 'test_content',
		],
		'testShouldReturnEmptyWhenResponseIs404' => [
			'config' => [
				'url' => 'https://example.org/missing.css',
				'file' => 'wp-content/cache/min/3rd-party/7d625bb89c6676f28481aaff03712139.css',
				'extension' => 'css',
				'found' => false,
				'reject_html' => true,
				'file_written' => false,
				'response' => [
					'code' => 404,
					'headers' => [ 'content-type' => 'text/html; charset=UTF-8' ],
					'body' => '<html><style>body{display:none}</style></html>',
				],
			],
			'expected' => '',
		],
		'testShouldReturnEmptyWhenRequestFailed' => [
			'config' => [
				'url' => 'https://example.org/failed.css',
				'file' => 'wp-content/cache/min/3rd-party/f01c3d6362760fefb49abfe557a7a109.css',
				'extension' => 'css',
				'found' => false,
				'reject_html' => true,
				'file_written' => false,
				'response' => [
					'code' => '',
					'headers' => [],
					'body' => '',
				],
			],
			'expected' => '',
		],
		'testShouldReturnEmptyWhenHtmlRejectedAndResponseIsHtml' => [
			'config' => [
				'url' => 'https://example.org/soft-404.css',
				'file' => 'wp-content/cache/min/3rd-party/06d25d894153a7efc489ce5ef8658973.css',
				'extension' => 'css',
				'found' => false,
				'reject_html' => true,
				'file_written' => false,
				'response' => [
					'code' => 200,
					'headers' => [ 'content-type' => 'text/html; charset=UTF-8' ],
					'body' => '<html><style>body{display:none}</style></html>',
				],
			],
			'expected' => '',
		],
		'testShouldReturnContentWhenHtmlAllowedAndResponseIsHtml' => [
			'config' => [
				'url' => 'https://example.org/script.js',
				'file' => 'wp-content/cache/min/3rd-party/1f0eab632b3b1f261000d623bf5e2e10.js',
				'extension' => 'js',
				'found' => false,
				'reject_html' => false,
				'file_written' => true,
				'response' => [
					'code' => 200,
					'headers' => [ 'content-type' => 'text/html; charset=UTF-8' ],
					'body' => 'var a = 1;',
				],
			],
			'expected' => 'var a = 1;',
		],
		'testShouldNameFileFromHashWhenPathHasExecutableSegment' => [
			'config' => [
				'url' => 'https://cdn.example.net/assets/script.php/x.js',
				'file' => 'wp-content/cache/min/3rd-party/8e435e7d7bafcdfd42e44cc058f76a19.js',
				'extension' => 'js',
				'found' => false,
				'reject_html' => false,
				'file_written' => true,
				'response' => [
					'code' => 200,
					'headers' => [ 'content-type' => 'application/javascript' ],
					'body' => 'var a = 1;',
				],
			],
			'expected' => 'var a = 1;',
		],
		'testShouldNameFileFromHashWhenExtensionOnlyInQuery' => [
			'config' => [
				'url' => 'https://cdn.example.net/loader?file=x.js',
				'file' => 'wp-content/cache/min/3rd-party/3d85fa05d3b0247fca43d3a151cb5c91.js',
				'extension' => 'js',
				'found' => false,
				'reject_html' => false,
				'file_written' => true,
				'response' => [
					'code' => 200,
					'headers' => [ 'content-type' => 'application/javascript' ],
					'body' => 'var a = 1;',
				],
			],
			'expected' => 'var a = 1;',
		],
		'testShouldFallBackToJsWhenExtensionIsNotAllowed' => [
			'config' => [
				'url' => 'https://cdn.example.net/app.js',
				'file' => 'wp-content/cache/min/3rd-party/545f92116c33c7d4ca53c577e6e58b0f.js',
				'extension' => 'php',
				'found' => false,
				'reject_html' => false,
				'file_written' => true,
				'response' => [
					'code' => 200,
					'headers' => [ 'content-type' => 'application/javascript' ],
					'body' => 'var a = 1;',
				],
			],
			'expected' => 'var a = 1;',
		],
	],
];
