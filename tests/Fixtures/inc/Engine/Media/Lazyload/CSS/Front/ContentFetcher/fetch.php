<?php
return [
	'PathShouldUseFilesystem' => [
		'config' => [
			'path' => '/var/www/html/wp-content/themes/a/style.css',
			'is_url' => false,
			'content' => 'content',
			'destination' => '/path/new',
			'local_path' => '/var/www/html/wp-content/themes/a/style.css',
		],
		'expected' => 'content',
	],
	'InternalImportShouldBeInlined' => [
		'config' => [
			'path' => '/var/www/html/wp-content/themes/a/style.css',
			'is_url' => false,
			'content' => '@import url("http://example.org/wp-content/themes/a/b.css");a{color:red}',
			'destination' => '/var/www/html/wp-content/cache/background-css/style.css',
			'local_path' => '/var/www/html/wp-content/themes/a/style.css',
			'import' => [
				'url' => 'http://example.org/wp-content/themes/a/b.css',
				'path' => '/var/www/html/wp-content/themes/a/b.css',
				'content' => 'b{color:blue}',
			],
		],
		'expected' => 'b{color:blue}a{color:red}',
	],
	'PathUnderAbspathShouldUseFilesystem' => [
		'config' => [
			'path' => '/var/www/html/wp-includes/css/dashicons.css',
			'is_url' => false,
			'content' => 'content',
			'destination' => '/path/new',
			'local_path' => '/var/www/html/wp-includes/css/dashicons.css',
		],
		'expected' => 'content',
	],
	'UppercaseExtensionShouldUseFilesystem' => [
		'config' => [
			'path' => '/var/www/html/wp-content/themes/a/STYLE.CSS',
			'is_url' => false,
			'content' => 'content',
			'destination' => '/path/new',
			'local_path' => '/var/www/html/wp-content/themes/a/STYLE.CSS',
		],
		'expected' => 'content',
	],
	'TraversalInsideBaseShouldBeNormalized' => [
		'config' => [
			'path' => '/var/www/html/wp-content/themes/../plugins/a.css',
			'is_url' => false,
			'content' => 'content',
			'destination' => '/path/new',
			'local_path' => '/var/www/html/wp-content/plugins/a.css',
		],
		'expected' => 'content',
	],
	'ContentDirOutsideAbspathShouldUseFilesystem' => [
		'config' => [
			'path' => '/srv/content/themes/a/style.css',
			'is_url' => false,
			'content' => 'content',
			'destination' => '/path/new',
			'local_path' => '/srv/content/themes/a/style.css',
			'wp_content_dir' => '/srv/content',
			'abspath' => '/var/www/html/',
		],
		'expected' => 'content',
	],
	'ContentDirWithDotDotSegmentShouldUseFilesystem' => [
		'config' => [
			'path' => '/var/www/html/wp-content/themes/a/style.css',
			'is_url' => false,
			'content' => 'content',
			'destination' => '/path/new',
			'local_path' => '/var/www/html/wp-content/themes/a/style.css',
			'wp_content_dir' => '/var/www/html/wp/../wp-content',
			'abspath' => '/var/www/html/wp/',
		],
		'expected' => 'content',
	],
	'LoopbackUrlShouldReturnFalse' => [
		'config' => [
			'path' => 'http://127.0.0.1:8080/x.css',
			'is_url' => false,
			'content' => 'content',
			'destination' => '/path/new',
		],
		'expected' => false,
	],
	'LoopbackPhpUrlShouldReturnFalse' => [
		'config' => [
			'path' => 'http://127.0.0.1:8080/x.php',
			'is_url' => false,
			'content' => 'content',
			'destination' => '/path/new',
		],
		'expected' => false,
	],
	'PhpFragmentUrlShouldReturnFalse' => [
		'config' => [
			'path' => 'http://10.0.0.1/status#x.php',
			'is_url' => false,
			'content' => 'content',
			'destination' => '/path/new',
		],
		'expected' => false,
	],
	'LocalPhpPathShouldReturnFalse' => [
		'config' => [
			'path' => '/var/www/html/wp-content/themes/a/style.php',
			'is_url' => false,
			'content' => 'content',
			'destination' => '/path/new',
		],
		'expected' => false,
	],
	'PharPathShouldReturnFalse' => [
		'config' => [
			'path' => 'phar:///var/www/html/wp-content/uploads/a.jpg/x.css',
			'is_url' => false,
			'content' => 'content',
			'destination' => '/path/new',
		],
		'expected' => false,
	],
	'UppercasePharPathShouldReturnFalse' => [
		'config' => [
			'path' => 'PHAR:///var/www/html/wp-content/uploads/a.jpg/x.css',
			'is_url' => false,
			'content' => 'content',
			'destination' => '/path/new',
		],
		'expected' => false,
	],
	'FileSchemeShouldReturnFalse' => [
		'config' => [
			'path' => 'file:///etc/x.css',
			'is_url' => false,
			'content' => 'content',
			'destination' => '/path/new',
		],
		'expected' => false,
	],
	'DataSchemeShouldReturnFalse' => [
		'config' => [
			'path' => 'data:text/css,body{}',
			'is_url' => false,
			'content' => 'content',
			'destination' => '/path/new',
		],
		'expected' => false,
	],
	'CompressZlibSchemeShouldReturnFalse' => [
		'config' => [
			'path' => 'compress.zlib:///var/www/html/wp-content/x.css',
			'is_url' => false,
			'content' => 'content',
			'destination' => '/path/new',
		],
		'expected' => false,
	],
	'ProtocolRelativePathShouldReturnFalse' => [
		'config' => [
			'path' => '//host/x.css',
			'is_url' => false,
			'content' => 'content',
			'destination' => '/path/new',
		],
		'expected' => false,
	],
	'SystemFileShouldReturnFalse' => [
		'config' => [
			'path' => '/etc/passwd',
			'is_url' => false,
			'content' => 'content',
			'destination' => '/path/new',
		],
		'expected' => false,
	],
	'OutsideCssShouldReturnFalse' => [
		'config' => [
			'path' => '/etc/x.css',
			'is_url' => false,
			'content' => 'content',
			'destination' => '/path/new',
		],
		'expected' => false,
	],
	'SiblingPrefixShouldReturnFalse' => [
		'config' => [
			'path' => '/var/www/html-evil/x.css',
			'is_url' => false,
			'content' => 'content',
			'destination' => '/path/new',
		],
		'expected' => false,
	],
	'TraversalOutsideBaseShouldReturnFalse' => [
		'config' => [
			'path' => '/var/www/html/../outside/x.css',
			'is_url' => false,
			'content' => 'content',
			'destination' => '/path/new',
		],
		'expected' => false,
	],
	'NonCssInBaseShouldReturnFalse' => [
		'config' => [
			'path' => '/var/www/html/wp-content/debug.log',
			'is_url' => false,
			'content' => 'content',
			'destination' => '/path/new',
		],
		'expected' => false,
	],
	'WindowsPathShouldUseFilesystem' => [
		'config' => [
			'path' => 'C:\\www\\wp-content\\themes\\a\\style.css',
			'is_url' => false,
			'content' => 'content',
			'destination' => '/path/new',
			'local_path' => 'C:/www/wp-content/themes/a/style.css',
			'wp_content_dir' => 'C:\\www\\wp-content',
			'abspath' => 'C:\\www\\',
			'realpath' => [
				'in' => 'C:/www/wp-content/themes/a/style.css',
				'out' => 'C:/www/wp-content/themes/a/style.css',
			],
		],
		'expected' => 'content',
	],
	'UrlShouldUseRemoteGet' => [
		'config' => [
			'path' => 'http://example.org/test',
			'is_url' => true,
			'content' => 'content',
			'response' => 'response',
			'code' => 200,
			'content_type' => 'text/css',
			'body' => 'body',
			'destination' => '/path/new'
		],
		'expected' => 'body'
	],
	'UrlContentNUllShouldReturnFalse' => [
		'config' => [
			'path' => 'http://example.org/test',
			'is_url' => true,
			'content' => 'content',
			'response' => 'response',
			'code' => 200,
			'body' => null,
			'destination' => '/path/new'
		],
		'expected' => false
	],
	'UrlNotFoundShouldReturnFalse' => [
		'config' => [
			'path' => 'http://example.org/missing.css',
			'is_url' => true,
			'content' => 'content',
			'response' => 'response',
			'code' => 404,
			'body' => '<html><style>body{display:none}</style></html>',
			'destination' => '/path/new'
		],
		'expected' => false
	],
	'UrlServedAsHtmlShouldReturnFalse' => [
		'config' => [
			'path' => 'http://example.org/soft-404.css',
			'is_url' => true,
			'content' => 'content',
			'response' => 'response',
			'code' => 200,
			'content_type' => 'text/html; charset=UTF-8',
			'body' => '<html><style>body{display:none}</style></html>',
			'destination' => '/path/new'
		],
		'expected' => false
	],
];
