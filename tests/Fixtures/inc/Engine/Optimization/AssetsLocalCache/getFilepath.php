<?php

return [
	'testShouldNameJsFileFromUrlHash' => [
		'config'   => [
			'url'       => 'https://cdn.example.net/lib/app.js',
			'extension' => 'js',
		],
		'expected' => 'wp-content/cache/min/3rd-party/399f9033d00c896ac82ecc13bbb157a5.js',
	],
	'testShouldNameCssFileFromUrlHash' => [
		'config'   => [
			'url'       => 'https://cdn.example.net/lib/style.css',
			'extension' => 'css',
		],
		'expected' => 'wp-content/cache/min/3rd-party/8291762adb73ec38ba86ee9141aae1ec.css',
	],
	'testShouldFallBackToJsForUnknownExtension' => [
		'config'   => [
			'url'       => 'https://cdn.example.net/lib/app.js',
			'extension' => 'php',
		],
		'expected' => 'wp-content/cache/min/3rd-party/399f9033d00c896ac82ecc13bbb157a5.js',
	],
	'testShouldIgnorePathExtension' => [
		'config'   => [
			'url'       => 'https://cdn.example.net/dir/file.php',
			'extension' => 'js',
		],
		'expected' => 'wp-content/cache/min/3rd-party/e521f0e6bdcf6ace49987faf60730bf3.js',
	],
	'testShouldIgnoreExecutableDirectorySegment' => [
		'config'   => [
			'url'       => 'https://cdn.example.net/dir/file.php/x.js',
			'extension' => 'js',
		],
		'expected' => 'wp-content/cache/min/3rd-party/53e93556da12923f5b73793bf6347dbd.js',
	],
	'testShouldIncludeQueryInHash' => [
		'config'   => [
			'url'       => 'https://cdn.example.net/loader?file=x.js',
			'extension' => 'js',
		],
		'expected' => 'wp-content/cache/min/3rd-party/3d85fa05d3b0247fca43d3a151cb5c91.js',
	],
	'testShouldIgnoreFragment' => [
		'config'   => [
			'url'       => 'https://cdn.example.net/lib/app.js#section',
			'extension' => 'js',
		],
		'expected' => 'wp-content/cache/min/3rd-party/399f9033d00c896ac82ecc13bbb157a5.js',
	],
	'testShouldAcceptProtocolRelativeUrl' => [
		'config'   => [
			'url'       => '//cdn.example.net/lib/app.js',
			'extension' => 'js',
		],
		'expected' => 'wp-content/cache/min/3rd-party/6b4613c808effa6a2b990b0830ed15e3.js',
	],
	'testShouldReturnEmptyWhenNoHost' => [
		'config'   => [
			'url'       => '/wp-content/themes/app.js',
			'extension' => 'js',
		],
		'expected' => '',
	],
	'testShouldReturnEmptyWhenNoPath' => [
		'config'   => [
			'url'       => 'https://cdn.example.net',
			'extension' => 'js',
		],
		'expected' => '',
	],
	'testShouldReturnEmptyWhenSchemeIsNotHttp' => [
		'config'   => [
			'url'       => 'ftp://cdn.example.net/lib/app.js',
			'extension' => 'js',
		],
		'expected' => '',
	],
	'testShouldReturnEmptyForEmptyUrl' => [
		'config'   => [
			'url'       => '',
			'extension' => 'js',
		],
		'expected' => '',
	],
];
