<?php

$base = '/var/www/wp-content/cache/min/1/';

return [
	'shouldReturnPathForPlainPath' => [
		'config'   => [
			'base_path' => $base,
			'path'      => '/wp-content/themes/twentytwenty/style.css',
		],
		'expected' => $base . 'wp-content/themes/twentytwenty/style.css',
	],
	'shouldDecodeEncodedSpace' => [
		'config'   => [
			'base_path' => $base,
			'path'      => '/path/to/my%20style.css',
		],
		'expected' => $base . 'path/to/my style.css',
	],
	'shouldDecodeEncodedUtf8' => [
		'config'   => [
			'base_path' => $base,
			'path'      => '/path/to/caf%C3%A9.css',
		],
		'expected' => $base . 'path/to/café.css',
	],
	'shouldResolveDotSegments' => [
		'config'   => [
			'base_path' => $base,
			'path'      => '/path/../other/./style.css',
		],
		'expected' => $base . 'other/style.css',
	],
	'shouldClampLeadingParentSegments' => [
		'config'   => [
			'base_path' => $base,
			'path'      => '/../../style.css',
		],
		'expected' => $base . 'style.css',
	],
	'shouldRejectEncodedSlash' => [
		'config'   => [
			'base_path' => $base,
			'path'      => '/..%2f..%2fother-dir%2fstyle.css',
		],
		'expected' => '',
	],
	'shouldRejectUppercaseEncodedDot' => [
		'config'   => [
			'base_path' => $base,
			'path'      => '/%2E%2E/%2E%2E/other-dir/style.css',
		],
		'expected' => '',
	],
	'shouldRejectEncodedBackslash' => [
		'config'   => [
			'base_path' => $base,
			'path'      => '/..%5c..%5cother-dir%5cstyle.css',
		],
		'expected' => '',
	],
	'shouldRejectDoubleEncodedSlash' => [
		'config'   => [
			'base_path' => $base,
			'path'      => '/..%252f..%252fother-dir%252fstyle.css',
		],
		'expected' => '',
	],
	'shouldRejectBackslash' => [
		'config'   => [
			'base_path' => $base,
			'path'      => '/..\\..\\other-dir\\style.css',
		],
		'expected' => '',
	],
	'shouldRejectNullByte' => [
		'config'   => [
			'base_path' => $base,
			'path'      => '/path/style%00.css',
		],
		'expected' => '',
	],
	'shouldRejectBasePathItself' => [
		'config'   => [
			'base_path' => $base,
			'path'      => '/',
		],
		'expected' => '',
	],
	'shouldRejectSiblingOfBaseWithoutTrailingSlash' => [
		'config'   => [
			'base_path' => rtrim( $base, '/' ),
			'path'      => '/-sibling/style.css',
		],
		'expected' => '',
	],
];
