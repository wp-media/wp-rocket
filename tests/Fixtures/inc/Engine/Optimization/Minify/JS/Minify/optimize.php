<?php

$original_html = <<<ORIGINAL_HTML
<html>
	<head>
		<title>Sample Page</title>
		<script type="text/javascript" src="http://example.org/wp-content/themes/twentytwenty/assets/script.js"></script>
		<script type="text/javascript" src="http://example.org/wp-content/plugins/hello-dolly/script.js"></script>
		<script type="text/javascript" src="http://example.org/wp-includes/js/jquery/jquery.js"></script>
	</head>
	<body>
	</body>
</html>
ORIGINAL_HTML;

$unchanged_script = function ( $src, array $not_files ) {
	$html = <<<HTML
<html>
	<head>
		<title>Sample Page</title>
		<script type="text/javascript" src="{$src}"></script>
	</head>
	<body>
	</body>
</html>
HTML;

	return [
		'original'     => $html,
		'expected'     => [
			'html'      => $html,
			'files'     => [],
			'not_files' => $not_files,
		],
		'cdn_host'     => [],
		'cdn_url'      => 'http://example.org',
		'site_url'     => 'http://example.org',
		'external_url' => $src,
	];
};

$hashed_script = function ( $src, string $slug, array $not_files, string $folders = '' ) {
	$hashed = '3rd-party/' . md5( $src ) . '/' . $folders . $slug . '.js';

	return [
		'original'     => <<<HTML
<html>
	<head>
		<title>Sample Page</title>
		<script type="text/javascript" src="{$src}"></script>
	</head>
	<body>
	</body>
</html>
HTML
		,
		'expected'     => [
			'html'      => <<<HTML
<html>
	<head>
		<title>Sample Page</title>
		<script data-minify="1" type="text/javascript" src="http://example.org/wp-content/cache/min/1/{$hashed}?ver={{mtime}}"></script>
	</head>
	<body>
	</body>
</html>
HTML
			,
			'files'     => [
				'wp-content/cache/min/1/' . $hashed,
				'wp-content/cache/min/1/' . $hashed . '.gz',
			],
			'not_files' => $not_files,
		],
		'cdn_host'     => [],
		'cdn_url'      => 'http://example.org',
		'site_url'     => 'http://example.org',
		'external_url' => $src,
	];
};

return [
	'vfs_dir' => 'wp-content/',

	'test_data' => [

		'minifyJsFiles' => [
			'original' => $original_html,
			'expected' => [
				'html'  => <<<EXPECTED_HTML
<html>
	<head>
		<title>Sample Page</title>
		<script data-minify="1" type="text/javascript" src="http://example.org/wp-content/cache/min/1/wp-content/themes/twentytwenty/assets/script.js?ver={{mtime}}"></script>
		<script data-minify="1" type="text/javascript" src="http://example.org/wp-content/cache/min/1/wp-content/plugins/hello-dolly/script.js?ver={{mtime}}"></script>
		<script type="text/javascript" src="http://example.org/wp-includes/js/jquery/jquery.js"></script>
	</head>
	<body>
	</body>
</html>
EXPECTED_HTML
				,
				'files' => [
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/assets/script.js',
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/assets/script.js.gz',
					'wp-content/cache/min/1/wp-content/plugins/hello-dolly/script.js',
					'wp-content/cache/min/1/wp-content/plugins/hello-dolly/script.js.gz',
				],
			],

			'cdn_host' => [],
			'cdn_url'  => 'http://example.org',
			'site_url' => 'http://example.org',
			'external_url' => '',
		],

		'minifyJssFileAndAddCdnCname' => [
			'original' => $original_html,
			'expected' => [
				'html' => <<<EXPECTED_HTML
<html>
	<head>
		<title>Sample Page</title>
		<script data-minify="1" type="text/javascript" src="https://123456.rocketcdn.me/wp-content/cache/min/1/wp-content/themes/twentytwenty/assets/script.js?ver={{mtime}}"></script>
		<script data-minify="1" type="text/javascript" src="https://123456.rocketcdn.me/wp-content/cache/min/1/wp-content/plugins/hello-dolly/script.js?ver={{mtime}}"></script>
		<script type="text/javascript" src="http://example.org/wp-includes/js/jquery/jquery.js"></script>
	</head>
	<body>
	</body>
</html>
EXPECTED_HTML
				,

				'files' => [
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/assets/script.js',
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/assets/script.js.gz',
					'wp-content/cache/min/1/wp-content/plugins/hello-dolly/script.js',
					'wp-content/cache/min/1/wp-content/plugins/hello-dolly/script.js.gz',
				],
			],

			'cdn_host' => [ '123456.rocketcdn.me' ],
			'cdn_url'  => 'https://123456.rocketcdn.me',
			'site_url' => 'http://example.org',
			'external_url' => '',
		],

		'minifyJsFilesWithCdnUrl' => [
			'original' => <<<ORIGINAL_HTML
<html>
	<head>
		<title>Sample Page</title>
		<script type="text/javascript" src="https://123456.rocketcdn.me/wp-content/themes/twentytwenty/assets/script.js"></script>
		<script type="text/javascript" src="https://123456.rocketcdn.me/wp-content/plugins/hello-dolly/script.js"></script>
		<script type="text/javascript" src="https://123456.rocketcdn.me/wp-includes/js/jquery/jquery.js"></script>
	</head>
	<body>
	</body>
</html>
ORIGINAL_HTML
			,
			'expected' => [
				'html' => <<<EXPECTED_HTML
<html>
	<head>
		<title>Sample Page</title>
		<script data-minify="1" type="text/javascript" src="https://123456.rocketcdn.me/wp-content/cache/min/1/wp-content/themes/twentytwenty/assets/script.js?ver={{mtime}}"></script>
		<script data-minify="1" type="text/javascript" src="https://123456.rocketcdn.me/wp-content/cache/min/1/wp-content/plugins/hello-dolly/script.js?ver={{mtime}}"></script>
		<script type="text/javascript" src="https://123456.rocketcdn.me/wp-includes/js/jquery/jquery.js"></script>
	</head>
	<body>
	</body>
</html>
EXPECTED_HTML
				,

				'files' => [
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/assets/script.js',
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/assets/script.js.gz',
					'wp-content/cache/min/1/wp-content/plugins/hello-dolly/script.js',
					'wp-content/cache/min/1/wp-content/plugins/hello-dolly/script.js.gz',
				],
			],

			'cdn_host' => [ '123456.rocketcdn.me' ],
			'cdn_url'  => 'https://123456.rocketcdn.me',
			'site_url' => 'http://example.org',
			'external_url' => '',
		],

		'minifyJsFilesWithCdnUrlWithSubdir' => [
			'original' => <<<ORIGINAL_HTML
<html>
	<head>
		<title>Sample Page</title>
		<script type="text/javascript" src="https://123456.rocketcdn.me/cdnpath/wp-content/themes/twentytwenty/assets/script.js"></script>
		<script type="text/javascript" src="https://123456.rocketcdn.me/cdnpath/wp-content/plugins/hello-dolly/script.js"></script>
		<script type="text/javascript" src="https://123456.rocketcdn.me/cdnpath/wp-includes/js/jquery/jquery.js"></script>
	</head>
	<body>
	</body>
</html>
ORIGINAL_HTML
			,
			'expected' => [
				'html' => <<<EXPECTED_HTML
<html>
	<head>
		<title>Sample Page</title>
		<script data-minify="1" type="text/javascript" src="https://123456.rocketcdn.me/cdnpath/wp-content/cache/min/1/wp-content/themes/twentytwenty/assets/script.js?ver={{mtime}}"></script>
		<script data-minify="1" type="text/javascript" src="https://123456.rocketcdn.me/cdnpath/wp-content/cache/min/1/wp-content/plugins/hello-dolly/script.js?ver={{mtime}}"></script>
		<script type="text/javascript" src="https://123456.rocketcdn.me/cdnpath/wp-includes/js/jquery/jquery.js"></script>
	</head>
	<body>
	</body>
</html>
EXPECTED_HTML
				,

				'files' => [
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/assets/script.js',
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/assets/script.js.gz',
					'wp-content/cache/min/1/wp-content/plugins/hello-dolly/script.js',
					'wp-content/cache/min/1/wp-content/plugins/hello-dolly/script.js.gz',
				],
			],

			'cdn_host' => [ '123456.rocketcdn.me/cdnpath' ],
			'cdn_url'  => 'https://123456.rocketcdn.me/cdnpath',
			'site_url' => 'http://example.org',
			'external_url' => '',
		],

		'minifyJsFilesWithExternalUrl' => [
			'original' => <<<ORIGINAL_HTML
<html>
	<head>
		<title>Sample Page</title>
		<script type="text/javascript" src="http://external-domain.org/path/to/external-script.js"></script>
	</head>
	<body>
	</body>
</html>
ORIGINAL_HTML
			,
			'expected' => [
				'html' => <<<EXPECTED_HTML
<html>
	<head>
		<title>Sample Page</title>
		<script data-minify="1" type="text/javascript" src="http://example.org/wp-content/cache/min/1/3rd-party/8d8befc4a7bd60a768bc6b5e34559b60/path/to/external-script.js?ver={{mtime}}"></script>
	</head>
	<body>
	</body>
</html>
EXPECTED_HTML
				,

				'files' => [
					'wp-content/cache/min/1/3rd-party/8d8befc4a7bd60a768bc6b5e34559b60/path/to/external-script.js',
					'wp-content/cache/min/1/3rd-party/8d8befc4a7bd60a768bc6b5e34559b60/path/to/external-script.js.gz',
				],
				'not_files' => [
					'wp-content/cache/min/1/path/to/external-script.js',
				],
				'exclusions_matching' => [ 'external-script' ],
			],

			'cdn_host' => [],
			'cdn_url'  => 'http://example.org',
			'site_url' => 'http://example.org',
			'external_url' => 'http://external-domain.org/path/to/external-script.js',
		],

		'minifyJsFilesWithExternalUrlWithValidIntegrityAttribute' => [
			'original' => <<<ORIGINAL_HTML
<html>
	<head>
		<title>Sample Page</title>
		<script type="text/javascript" src="http://external-domain.org/path/to/external-script.js"></script>
	</head>
	<body>
	</body>
</html>
ORIGINAL_HTML
			,
			'expected' => [
				'html' => <<<EXPECTED_HTML
<html>
	<head>
		<title>Sample Page</title>
		<script data-minify="1" type="text/javascript" src="http://example.org/wp-content/cache/min/1/3rd-party/8d8befc4a7bd60a768bc6b5e34559b60/path/to/external-script.js?ver={{mtime}}"></script>
	</head>
	<body>
	</body>
</html>
EXPECTED_HTML
				,

				'files' => [
					'wp-content/cache/min/1/3rd-party/8d8befc4a7bd60a768bc6b5e34559b60/path/to/external-script.js',
					'wp-content/cache/min/1/3rd-party/8d8befc4a7bd60a768bc6b5e34559b60/path/to/external-script.js.gz',
				],
				'not_files' => [
					'wp-content/cache/min/1/path/to/external-script.js',
				],
			],

			'cdn_host' => [],
			'cdn_url'  => 'http://example.org',
			'site_url' => 'http://example.org',
			'external_url' => 'http://external-domain.org/path/to/external-script.js',
			'has_integrity' => true,
			'valid_integrity' => true
		],

		'minifyJsFilesWithExternalUrlWithNotValidIntegrityAttribute' => [
			'original' => <<<ORIGINAL_HTML
<html>
	<head>
		<title>Sample Page</title>
		<script type="text/javascript" src="http://external-domain.org/path/to/external-script.js"></script>
	</head>
	<body>
	</body>
</html>
ORIGINAL_HTML
			,
			'expected' => [
				'html' => <<<EXPECTED_HTML
<html>
	<head>
		<title>Sample Page</title>
		<script type="text/javascript" src="http://external-domain.org/path/to/external-script.js"></script>
	</head>
	<body>
	</body>
</html>
EXPECTED_HTML
				,

				'files' => [
				],
			],

			'cdn_host' => [],
			'cdn_url'  => 'http://example.org',
			'site_url' => 'http://example.org',
			'external_url' => 'http://external-domain.org/path/to/external-script.js',
			'has_integrity' => true,
			'valid_integrity' => false
		],

		'minifyJsFilesWithGoogleCSE' => [
			'original' => <<<ORIGINAL_HTML
<html>
	<head>
		<title>Sample Page</title>
		<script type="text/javascript" src="https://cse.google.com/cse.js?cx=xxx:xxx"></script>
	</head>
	<body>
	</body>
</html>
ORIGINAL_HTML
			,
			'expected' => [
				'html' => <<<EXPECTED_HTML
<html>
	<head>
		<title>Sample Page</title>
		<script type="text/javascript" src="https://cse.google.com/cse.js?cx=xxx:xxx"></script>
	</head>
	<body>
	</body>
</html>
EXPECTED_HTML
				,

				'files' => [
				],
			],

			'cdn_host' => [],
			'cdn_url'  => 'http://example.org',
			'site_url' => 'http://example.org',
			'external_url' => 'https://cse.google.com/cse.js?cx=xxx:xxx',
		],
		'minifyJsFileWithDotSegmentsInsideMinifyBase' => [
			'original' => <<<ORIGINAL_HTML
<html>
	<head>
		<title>Sample Page</title>
		<script type="text/javascript" src="http://external-domain.org/path/../path/to/./external-script.js"></script>
	</head>
	<body>
	</body>
</html>
ORIGINAL_HTML
			,
			'expected' => [
				'html'  => <<<EXPECTED_HTML
<html>
	<head>
		<title>Sample Page</title>
		<script data-minify="1" type="text/javascript" src="http://example.org/wp-content/cache/min/1/3rd-party/928b6b850200474eb96d0474d30d3c9d/path/path/to/external-script.js?ver={{mtime}}"></script>
	</head>
	<body>
	</body>
</html>
EXPECTED_HTML
				,
				'files' => [
					'wp-content/cache/min/1/3rd-party/928b6b850200474eb96d0474d30d3c9d/path/path/to/external-script.js',
					'wp-content/cache/min/1/3rd-party/928b6b850200474eb96d0474d30d3c9d/path/path/to/external-script.js.gz',
				],
				'not_files' => [
					'wp-content/cache/min/1/path/to/external-script.js',
				],
			],

			'cdn_host'     => [],
			'cdn_url'      => 'http://example.org',
			'site_url'     => 'http://example.org',
			'external_url' => 'http://external-domain.org/path/../path/to/./external-script.js',
		],

		'minifyJsFileWithEncodedSpaceInName' => [
			'original' => <<<ORIGINAL_HTML
<html>
	<head>
		<title>Sample Page</title>
		<script type="text/javascript" src="http://external-domain.org/path/to/my%20style.js"></script>
	</head>
	<body>
	</body>
</html>
ORIGINAL_HTML
			,
			'expected' => [
				'html'  => <<<EXPECTED_HTML
<html>
	<head>
		<title>Sample Page</title>
		<script data-minify="1" type="text/javascript" src="http://example.org/wp-content/cache/min/1/3rd-party/406bfb66d8f79e91c45e472697a9c93f/path/to/my-style.js?ver={{mtime}}"></script>
	</head>
	<body>
	</body>
</html>
EXPECTED_HTML
				,
				'files' => [
					'wp-content/cache/min/1/3rd-party/406bfb66d8f79e91c45e472697a9c93f/path/to/my-style.js',
					'wp-content/cache/min/1/3rd-party/406bfb66d8f79e91c45e472697a9c93f/path/to/my-style.js.gz',
				],
				'not_files' => [
					'wp-content/cache/min/1/path/to/my style.js',
				],
			],

			'cdn_host'     => [],
			'cdn_url'      => 'http://example.org',
			'site_url'     => 'http://example.org',
			'external_url' => 'http://external-domain.org/path/to/my%20style.js',
		],

		'minifyJsFileWithEncodedUtf8InName' => [
			'original' => <<<ORIGINAL_HTML
<html>
	<head>
		<title>Sample Page</title>
		<script type="text/javascript" src="http://external-domain.org/path/to/caf%C3%A9.js"></script>
	</head>
	<body>
	</body>
</html>
ORIGINAL_HTML
			,
			'expected' => [
				'html'  => <<<EXPECTED_HTML
<html>
	<head>
		<title>Sample Page</title>
		<script data-minify="1" type="text/javascript" src="http://example.org/wp-content/cache/min/1/3rd-party/5f4d0edb395cfffe21ed61c182673edd/path/to/caf.js?ver={{mtime}}"></script>
	</head>
	<body>
	</body>
</html>
EXPECTED_HTML
				,
				'files' => [
					'wp-content/cache/min/1/3rd-party/5f4d0edb395cfffe21ed61c182673edd/path/to/caf.js',
					'wp-content/cache/min/1/3rd-party/5f4d0edb395cfffe21ed61c182673edd/path/to/caf.js.gz',
				],
				'not_files' => [
					'wp-content/cache/min/1/path/to/café.js',
				],
			],

			'cdn_host'     => [],
			'cdn_url'      => 'http://example.org',
			'site_url'     => 'http://example.org',
			'external_url' => 'http://external-domain.org/path/to/caf%C3%A9.js',
		],

		'skipJsFileWithEncodedSlashes' => $unchanged_script(
			'http://example.org/..%2f..%2f..%2fother-dir%2fscript.js',
			[ 'wp-content/other-dir/script.js' ]
		),

		'skipJsFileWithMixedCaseEncodedSlashes' => $unchanged_script(
			'http://example.org/..%2F..%2f..%2Fother-dir%2Fscript.js',
			[ 'wp-content/other-dir/script.js' ]
		),

		'skipJsFileWithEncodedDots' => $unchanged_script(
			'http://example.org/%2e%2e/%2E%2E/%2e%2e/other-dir/script.js',
			[ 'wp-content/other-dir/script.js' ]
		),

		'skipJsFileWithDoubleEncodedSlashes' => $unchanged_script(
			'http://example.org/..%252f..%252f..%252fother-dir%252fscript.js',
			[
				'wp-content/other-dir/script.js',
				'wp-content/cache/min/1/..%2f..%2f..%2fother-dir%2fscript.js',
			]
		),

		'skipJsFileWithEncodedBackslashes' => $unchanged_script(
			'http://example.org/..%5c..%5c..%5cother-dir%5cscript.js',
			[
				'wp-content/other-dir/script.js',
				'wp-content/cache/min/1/..\\..\\..\\other-dir\\script.js',
			]
		),

		'skipJsFileWithEncodedSlashesIntoSiblingDirectory' => $unchanged_script(
			'http://example.org/..%2f1-sibling%2fscript.js',
			[ 'wp-content/cache/min/1-sibling/script.js' ]
		),

		'minifyExternalJsFileWithEncodedSlashesUnderHashedName' => $hashed_script(
			'http://external-domain.org/..%2f..%2f..%2fother-dir%2fscript.js',
			'script',
			[
				'wp-content/other-dir/script.js',
				'wp-content/cache/min/1/..%2f..%2f..%2fother-dir%2fscript.js',
			]
		),

		'minifyExternalJsFileWithExecutablePathSegmentUnderHashedName' => $hashed_script(
			'http://external-domain.org/path/file.php/script.js',
			'script',
			[ 'wp-content/cache/min/1/path/file.php/script.js' ],
			'path/file-php/'
		),

		'minifyExternalJsFileWithSiteLocalPathUnderHashedName' => $hashed_script(
			'http://external-domain.org/wp-content/plugins/hello-dolly/script.js',
			'script',
			[ 'wp-content/cache/min/1/wp-content/plugins/hello-dolly/script.js' ],
			'wp-content/plugins/hello-dolly/'
		),

		'minifyExternalJsFileWithDotsInNameUnderSlug' => $hashed_script(
			'http://external-domain.org/path/library.php.min.js',
			'library-php.min',
			[ 'wp-content/cache/min/1/path/library.php.min.js' ],
			'path/'
		),

		'minifyExternalJsFileWithLongNameUnderCappedSlug' => $hashed_script(
			'http://external-domain.org/path/' . str_repeat( 'a', 49 ) . '.' . str_repeat( 'b', 20 ) . '.js',
			str_repeat( 'a', 49 ),
			[ 'wp-content/cache/min/1/path/' . str_repeat( 'a', 49 ) . '.' . str_repeat( 'b', 20 ) . '.js' ],
			'path/'
		),

		'minifyExternalJsFileWithEncodedAndUnicodeNameUnderSlug' => $hashed_script(
			'http://external-domain.org/path/%E2%9C%93-check%2Bplus.js',
			'check-plus',
			[ 'wp-content/cache/min/1/path/%E2%9C%93-check%2Bplus.js' ],
			'path/'
		),

		'minifyExternalJsFileWithEmptyNameUnderFixedName' => $hashed_script(
			'http://external-domain.org/path/.js',
			'asset',
			[ 'wp-content/cache/min/1/path/.js' ],
			'path/'
		),

		'minifyExternalJsFileKeepsVersionedName' => $hashed_script(
			'https://code.jquery.com/jquery-3.7.1.min.js',
			'jquery-3.7.1.min',
			[ 'wp-content/cache/min/1/jquery-3.7.1.min.js' ]
		),

		'minifyExternalJsFileKeepsLibraryFolders' => $hashed_script(
			'https://cdnjs.cloudflare.com/ajax/libs/lodash.js/4.17.21/lodash.min.js',
			'lodash.min',
			[ 'wp-content/cache/min/1/ajax/libs/lodash.js/4.17.21/lodash.min.js' ],
			'ajax/libs/lodash-js/4.17.21/'
		),

		'minifyExternalJsFileKeepsAtSignInPackageFolders' => $hashed_script(
			'https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick.min.js',
			'slick.min',
			[ 'wp-content/cache/min/1/npm/slick-carousel@1.8.1/slick/slick.min.js' ],
			'npm/slick-carousel@1.8.1/slick/'
		),

		'minifyExternalJsFileKeepsAtSignInScopedPackageFolders' => $hashed_script(
			'https://cdn.jsdelivr.net/npm/@fancyapps/ui@5.0/dist/fancybox/fancybox.umd.js',
			'fancybox-umd',
			[ 'wp-content/cache/min/1/npm/@fancyapps/ui@5.0/dist/fancybox/fancybox.umd.js' ],
			'npm/@fancyapps/ui@5.0/dist/fancybox/'
		),
	],
];
