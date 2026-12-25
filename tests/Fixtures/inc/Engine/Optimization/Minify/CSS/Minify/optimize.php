<?php

$original_html = <<<ORIGINAL_HTML
<html>
	<head>
		<title>Sample Page</title>
		<link rel="stylesheet" href="http://example.org/wp-content/themes/twentytwenty/style.css" type="text/css" media="all">
		<link rel="stylesheet" href="http://example.org/wp-content/plugins/hello-dolly/style.css">
		<link rel="stylesheet" href="http://example.org/wp-includes/css/dashicons.min.css">
		<link rel="stylesheet" href="http://example.org/wp-content/themes/twentytwenty/style-font-face.min.css">
	</head>
	<body>
	</body>
</html>
ORIGINAL_HTML;

$unchanged_style = function ( $href, array $not_files ) {
	$html = <<<HTML
<html>
	<head>
		<title>Sample Page</title>
		<link rel="stylesheet" href="{$href}" type="text/css" media="all">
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
		'external_url' => $href,
	];
};

$hashed_style = function ( $href, string $slug, array $not_files, string $folders = '' ) {
	$hashed = '3rd-party/' . md5( $href ) . '/' . $folders . $slug . '.css';

	return [
		'original'     => <<<HTML
<html>
	<head>
		<title>Sample Page</title>
		<link rel="stylesheet" href="{$href}" type="text/css" media="all">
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
		<link data-minify="1" rel="stylesheet" href="http://example.org/wp-content/cache/min/1/{$hashed}?ver={{mtime}}" type="text/css" media="all">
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
		'external_url' => $href,
	];
};

return [
	'vfs_dir' => 'wp-content/',

	'test_data' => [

		'minifyCssFiles' => [
			'original' => $original_html,

			'expected' => [
				'html'  => <<<EXPECTED_HTML
<html>
	<head>
		<title>Sample Page</title>
		<link data-minify="1" rel="stylesheet" href="http://example.org/wp-content/cache/min/1/wp-content/themes/twentytwenty/style.css?ver={{mtime}}" type="text/css" media="all">
		<link data-minify="1" rel="stylesheet" href="http://example.org/wp-content/cache/min/1/wp-content/plugins/hello-dolly/style.css?ver={{mtime}}">
		<link rel="stylesheet" href="http://example.org/wp-includes/css/dashicons.min.css">
		<link data-minify="1" rel="stylesheet" href="http://example.org/wp-content/cache/min/1/wp-content/themes/twentytwenty/style-font-face.min.css?ver={{mtime}}">
	</head>
	<body>
	</body>
</html>
EXPECTED_HTML
				,
				'files' => [
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/style.css',
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/style.css.gz',
					'wp-content/cache/min/1/wp-content/plugins/hello-dolly/style.css',
					'wp-content/cache/min/1/wp-content/plugins/hello-dolly/style.css.gz',
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/style-font-face.min.css',
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/style-font-face.min.css.gz',
				],
			],

			'cdn_host'     => [],
			'cdn_url'      => 'http://example.org',
			'site_url'     => 'http://example.org',
			'external_url' => '',
		],

		'minifyCssFilesWithRelativeURLs' => [
			'original' => <<<ORIGINAL_HTML
<html>
	<head>
		<title>Sample Page</title>
		<link rel="stylesheet" href="/wp-content/themes/twentytwenty/style.css" type="text/css" media="all">
		<link rel="stylesheet" href="/wp-content/plugins/hello-dolly/style.css">
		<link rel="stylesheet" href="/wp-includes/css/dashicons.min.css">
		<link rel="stylesheet" href="/wp-content/themes/twentytwenty/style-font-face.min.css">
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
		<link data-minify="1" rel="stylesheet" href="http://example.org/wp-content/cache/min/1/wp-content/themes/twentytwenty/style.css?ver={{mtime}}" type="text/css" media="all">
		<link data-minify="1" rel="stylesheet" href="http://example.org/wp-content/cache/min/1/wp-content/plugins/hello-dolly/style.css?ver={{mtime}}">
		<link rel="stylesheet" href="/wp-includes/css/dashicons.min.css">
		<link data-minify="1" rel="stylesheet" href="http://example.org/wp-content/cache/min/1/wp-content/themes/twentytwenty/style-font-face.min.css?ver={{mtime}}">
	</head>
	<body>
	</body>
</html>
EXPECTED_HTML
				,
				'files' => [
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/style.css',
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/style.css.gz',
					'wp-content/cache/min/1/wp-content/plugins/hello-dolly/style.css',
					'wp-content/cache/min/1/wp-content/plugins/hello-dolly/style.css.gz',
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/style-font-face.min.css',
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/style-font-face.min.css.gz',
				],
			],

			'cdn_host'     => [],
			'cdn_url'      => 'http://example.org',
			'site_url'     => 'http://example.org',
			'external_url' => '',
		],

		'minifyCssFileAndAddCdnCname' => [
			'original' => $original_html,
			'expected' => [
				'html' => <<<EXPECTED_HTML
<html>
	<head>
		<title>Sample Page</title>
		<link data-minify="1" rel="stylesheet" href="https://123456.rocketcdn.me/wp-content/cache/min/1/wp-content/themes/twentytwenty/style.css?ver={{mtime}}" type="text/css" media="all">
		<link data-minify="1" rel="stylesheet" href="https://123456.rocketcdn.me/wp-content/cache/min/1/wp-content/plugins/hello-dolly/style.css?ver={{mtime}}">
		<link rel="stylesheet" href="http://example.org/wp-includes/css/dashicons.min.css">
		<link data-minify="1" rel="stylesheet" href="https://123456.rocketcdn.me/wp-content/cache/min/1/wp-content/themes/twentytwenty/style-font-face.min.css?ver={{mtime}}">
	</head>
	<body>
	</body>
</html>
EXPECTED_HTML
				,

				'files' => [
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/style.css',
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/style.css.gz',
					'wp-content/cache/min/1/wp-content/plugins/hello-dolly/style.css',
					'wp-content/cache/min/1/wp-content/plugins/hello-dolly/style.css.gz',
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/style-font-face.min.css',
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/style-font-face.min.css.gz',
				],
			],

			'cdn_host'     => [ '123456.rocketcdn.me' ],
			'cdn_url'      => 'https://123456.rocketcdn.me',
			'site_url'     => 'http://example.org',
			'external_url' => '',
		],

		'minifyCssFilesWithCdnUrl' => [
			'original' => <<<ORIGINAL_HTML
<html>
	<head>
		<title>Sample Page</title>
		<link rel="stylesheet" href="https://123456.rocketcdn.me/wp-content/themes/twentytwenty/style.css" type="text/css" media="all">
		<link rel="stylesheet" href="https://123456.rocketcdn.me/wp-content/plugins/hello-dolly/style.css">
		<link rel="stylesheet" href="https://123456.rocketcdn.me/wp-includes/css/dashicons.min.css">
		<link rel="stylesheet" href="https://123456.rocketcdn.me/wp-content/themes/twentytwenty/style-font-face.min.css">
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
		<link data-minify="1" rel="stylesheet" href="https://123456.rocketcdn.me/wp-content/cache/min/1/wp-content/themes/twentytwenty/style.css?ver={{mtime}}" type="text/css" media="all">
		<link data-minify="1" rel="stylesheet" href="https://123456.rocketcdn.me/wp-content/cache/min/1/wp-content/plugins/hello-dolly/style.css?ver={{mtime}}">
		<link rel="stylesheet" href="https://123456.rocketcdn.me/wp-includes/css/dashicons.min.css">
		<link data-minify="1" rel="stylesheet" href="https://123456.rocketcdn.me/wp-content/cache/min/1/wp-content/themes/twentytwenty/style-font-face.min.css?ver={{mtime}}">
	</head>
	<body>
	</body>
</html>
EXPECTED_HTML
				,

				'files' => [
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/style.css',
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/style.css.gz',
					'wp-content/cache/min/1/wp-content/plugins/hello-dolly/style.css',
					'wp-content/cache/min/1/wp-content/plugins/hello-dolly/style.css.gz',
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/style-font-face.min.css',
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/style-font-face.min.css.gz',
				],
			],

			'cdn_host'     => [ '123456.rocketcdn.me' ],
			'cdn_url'      => 'https://123456.rocketcdn.me',
			'site_url'     => 'http://example.org',
			'external_url' => '',
		],

		'minifyCssFilesWithCdnUrlWithSubdir' => [
			'original' => <<<ORIGINAL_HTML
<html>
	<head>
		<title>Sample Page</title>
		<link rel="stylesheet" href="https://123456.rocketcdn.me/cdnpath/wp-content/themes/twentytwenty/style.css" type="text/css" media="all">
		<link rel="stylesheet" href="https://123456.rocketcdn.me/cdnpath/wp-content/plugins/hello-dolly/style.css">
		<link rel="stylesheet" href="https://123456.rocketcdn.me/cdnpath/wp-includes/css/dashicons.min.css">
		<link rel="stylesheet" href="https://123456.rocketcdn.me/cdnpath/wp-content/themes/twentytwenty/style-font-face.min.css">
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
		<link data-minify="1" rel="stylesheet" href="https://123456.rocketcdn.me/cdnpath/wp-content/cache/min/1/wp-content/themes/twentytwenty/style.css?ver={{mtime}}" type="text/css" media="all">
		<link data-minify="1" rel="stylesheet" href="https://123456.rocketcdn.me/cdnpath/wp-content/cache/min/1/wp-content/plugins/hello-dolly/style.css?ver={{mtime}}">
		<link rel="stylesheet" href="https://123456.rocketcdn.me/cdnpath/wp-includes/css/dashicons.min.css">
		<link data-minify="1" rel="stylesheet" href="https://123456.rocketcdn.me/cdnpath/wp-content/cache/min/1/wp-content/themes/twentytwenty/style-font-face.min.css?ver={{mtime}}">
	</head>
	<body>
	</body>
</html>
EXPECTED_HTML
				,
				'files' => [
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/style.css',
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/style.css.gz',
					'wp-content/cache/min/1/wp-content/plugins/hello-dolly/style.css',
					'wp-content/cache/min/1/wp-content/plugins/hello-dolly/style.css.gz',
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/style-font-face.min.css',
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/style-font-face.min.css.gz',
				],
			],

			'cdn_host'     => [ '123456.rocketcdn.me/cdnpath' ],
			'cdn_url'      => 'https://123456.rocketcdn.me/cdnpath',
			'site_url'     => 'http://example.org',
			'external_url' => '',
		],

		'minifyExternalCssFiles' => [
			'original' => <<<ORIGINAL_HTML
<html>
	<head>
		<title>Sample Page</title>
		<link rel="stylesheet" href="http://external-domain.org/path/to/style.css" type="text/css" media="all">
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
		<link data-minify="1" rel="stylesheet" href="http://example.org/wp-content/cache/min/1/3rd-party/c9b65e7159198c2cfb77148444c22aa6/path/to/style.css?ver={{mtime}}" type="text/css" media="all">
	</head>
	<body>
	</body>
</html>
EXPECTED_HTML
				,
				'files' => [
					'wp-content/cache/min/1/3rd-party/c9b65e7159198c2cfb77148444c22aa6/path/to/style.css',
					'wp-content/cache/min/1/3rd-party/c9b65e7159198c2cfb77148444c22aa6/path/to/style.css.gz',
				],
				'not_files' => [
					'wp-content/cache/min/1/path/to/style.css',
				],
				'exclusions_matching' => [ '/style' ],
			],

			'cdn_host'     => [],
			'cdn_url'      => 'http://example.org',
			'site_url'     => 'http://example.org',
			'external_url' => 'http://external-domain.org/path/to/style.css',
		],

		'minifyExternalCssFilesWithValidIntegrityAttribute' => [
			'original' => <<<ORIGINAL_HTML
<html>
	<head>
		<title>Sample Page</title>
		<link rel="stylesheet" href="http://external-domain.org/path/to/style.css" integrity="sha384-Iwk3Na27oumffZOWcRt56FelXSzZqulFKATFo2oGfWyNRov+XJlD798hbG25kbVd" type="text/css" media="all">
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
		<link data-minify="1" rel="stylesheet" href="http://example.org/wp-content/cache/min/1/3rd-party/c9b65e7159198c2cfb77148444c22aa6/path/to/style.css?ver={{mtime}}" type="text/css" media="all">
	</head>
	<body>
	</body>
</html>
EXPECTED_HTML
				,
				'files' => [
					'wp-content/cache/min/1/3rd-party/c9b65e7159198c2cfb77148444c22aa6/path/to/style.css',
					'wp-content/cache/min/1/3rd-party/c9b65e7159198c2cfb77148444c22aa6/path/to/style.css.gz',
				],
				'not_files' => [
					'wp-content/cache/min/1/path/to/style.css',
				],
			],

			'cdn_host'        => [],
			'cdn_url'         => 'http://example.org',
			'site_url'        => 'http://example.org',
			'external_url'    => 'http://external-domain.org/path/to/style.css',
			'excluded_css'		=> [],
			'has_integrity'   => true,
			'valid_integrity' => true
		],

		'minifyExternalCssFilesWithNotValidIntegrityAttribute' => [
			'original' => <<<ORIGINAL_HTML
<html>
	<head>
		<title>Sample Page</title>
		<link rel="stylesheet" href="http://external-domain.org/path/to/style.css" integrity="sha384-Notvalid" type="text/css" media="all">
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
		<link rel="stylesheet" href="http://external-domain.org/path/to/style.css" integrity="sha384-Notvalid" type="text/css" media="all">
	</head>
	<body>
	</body>
</html>
EXPECTED_HTML
				,
				'files' => [
				],
			],

			'cdn_host'        => [],
			'cdn_url'         => 'http://example.org',
			'site_url'        => 'http://example.org',
			'external_url'    => 'http://external-domain.org/path/to/style.css',
			'excluded_css'		=> [],
			'has_integrity'   => true,
			'valid_integrity' => false
		],

		'excludeExternalCssFilesInExcludedCSSList' => [
			'original' => <<<ORIGINAL_HTML
<html>
	<head>
		<title>Sample Page</title>
		<link rel="stylesheet" href="http://excluded-external-domain.org/path/to/style.css" type="text/css" media="all">
		<link rel="stylesheet" href="http://subdomain.excluded-domain.org/path/to/style.css" type="text/css" media="all">
		<link rel="stylesheet" href="http://another-excluded-domain.org/path/to/style.css" type="text/css" media="all">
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
		<link rel="stylesheet" href="http://excluded-external-domain.org/path/to/style.css" type="text/css" media="all">
		<link rel="stylesheet" href="http://subdomain.excluded-domain.org/path/to/style.css" type="text/css" media="all">
		<link rel="stylesheet" href="http://another-excluded-domain.org/path/to/style.css" type="text/css" media="all">
	</head>
	<body>
	</body>
</html>
EXPECTED_HTML
				,
				'files' => [
				],
			],

			'cdn_host'     => [],
			'cdn_url'      => 'http://example.org',
			'site_url'     => 'http://example.org',
			'external_url' => 'http://external-domain.org/path/to/style.css',
			'excluded_css' => [
				'urls' => [
					'http://excluded-external-domain.org/path/to/style.css',
					'http://subdomain.excluded-domain.org/path/to/style.css',
					'http://another-excluded-domain.org/path/to/style.css',
				],
				'excluded_terms' => [
					'excluded-external-domain.org/path/to/style.css',
					'subdomain.excluded-domain.org/path/to/style.css',
					'another-excluded-domain.org',
				],
			],
		],
		'minifyCssFileWithDotSegmentsInsideMinifyBase' => [
			'original' => <<<ORIGINAL_HTML
<html>
	<head>
		<title>Sample Page</title>
		<link rel="stylesheet" href="http://external-domain.org/path/../path/to/./style.css" type="text/css" media="all">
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
		<link data-minify="1" rel="stylesheet" href="http://example.org/wp-content/cache/min/1/3rd-party/3d0494e8f9cf6cd1bc149d12c05f857f/path/path/to/style.css?ver={{mtime}}" type="text/css" media="all">
	</head>
	<body>
	</body>
</html>
EXPECTED_HTML
				,
				'files' => [
					'wp-content/cache/min/1/3rd-party/3d0494e8f9cf6cd1bc149d12c05f857f/path/path/to/style.css',
					'wp-content/cache/min/1/3rd-party/3d0494e8f9cf6cd1bc149d12c05f857f/path/path/to/style.css.gz',
				],
				'not_files' => [
					'wp-content/cache/min/1/path/to/style.css',
				],
			],

			'cdn_host'     => [],
			'cdn_url'      => 'http://example.org',
			'site_url'     => 'http://example.org',
			'external_url' => 'http://external-domain.org/path/../path/to/./style.css',
		],

		'minifyCssFileWithEncodedSpaceInName' => [
			'original' => <<<ORIGINAL_HTML
<html>
	<head>
		<title>Sample Page</title>
		<link rel="stylesheet" href="http://external-domain.org/path/to/my%20style.css" type="text/css" media="all">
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
		<link data-minify="1" rel="stylesheet" href="http://example.org/wp-content/cache/min/1/3rd-party/7a646361606beb02142771131e05f19e/path/to/my-style.css?ver={{mtime}}" type="text/css" media="all">
	</head>
	<body>
	</body>
</html>
EXPECTED_HTML
				,
				'files' => [
					'wp-content/cache/min/1/3rd-party/7a646361606beb02142771131e05f19e/path/to/my-style.css',
					'wp-content/cache/min/1/3rd-party/7a646361606beb02142771131e05f19e/path/to/my-style.css.gz',
				],
				'not_files' => [
					'wp-content/cache/min/1/path/to/my style.css',
				],
			],

			'cdn_host'     => [],
			'cdn_url'      => 'http://example.org',
			'site_url'     => 'http://example.org',
			'external_url' => 'http://external-domain.org/path/to/my%20style.css',
		],

		'minifyCssFileWithEncodedUtf8InName' => [
			'original' => <<<ORIGINAL_HTML
<html>
	<head>
		<title>Sample Page</title>
		<link rel="stylesheet" href="http://external-domain.org/path/to/caf%C3%A9.css" type="text/css" media="all">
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
		<link data-minify="1" rel="stylesheet" href="http://example.org/wp-content/cache/min/1/3rd-party/3a4f7f258be40a2c58df1a3736e9f448/path/to/caf.css?ver={{mtime}}" type="text/css" media="all">
	</head>
	<body>
	</body>
</html>
EXPECTED_HTML
				,
				'files' => [
					'wp-content/cache/min/1/3rd-party/3a4f7f258be40a2c58df1a3736e9f448/path/to/caf.css',
					'wp-content/cache/min/1/3rd-party/3a4f7f258be40a2c58df1a3736e9f448/path/to/caf.css.gz',
				],
				'not_files' => [
					'wp-content/cache/min/1/path/to/café.css',
				],
			],

			'cdn_host'     => [],
			'cdn_url'      => 'http://example.org',
			'site_url'     => 'http://example.org',
			'external_url' => 'http://external-domain.org/path/to/caf%C3%A9.css',
		],

		'skipCssFileWithEncodedSlashes' => $unchanged_style(
			'http://example.org/..%2f..%2f..%2fother-dir%2fstyle.css',
			[ 'wp-content/other-dir/style.css' ]
		),

		'skipCssFileWithMixedCaseEncodedSlashes' => $unchanged_style(
			'http://example.org/..%2F..%2f..%2Fother-dir%2Fstyle.css',
			[ 'wp-content/other-dir/style.css' ]
		),

		'skipCssFileWithEncodedDots' => $unchanged_style(
			'http://example.org/%2e%2e/%2E%2E/%2e%2e/other-dir/style.css',
			[ 'wp-content/other-dir/style.css' ]
		),

		'skipCssFileWithDoubleEncodedSlashes' => $unchanged_style(
			'http://example.org/..%252f..%252f..%252fother-dir%252fstyle.css',
			[
				'wp-content/other-dir/style.css',
				'wp-content/cache/min/1/..%2f..%2f..%2fother-dir%2fstyle.css',
			]
		),

		'skipCssFileWithEncodedBackslashes' => $unchanged_style(
			'http://example.org/..%5c..%5c..%5cother-dir%5cstyle.css',
			[
				'wp-content/other-dir/style.css',
				'wp-content/cache/min/1/..\\..\\..\\other-dir\\style.css',
			]
		),

		'skipCssFileWithEncodedSlashesIntoSiblingDirectory' => $unchanged_style(
			'http://example.org/..%2f1-sibling%2fstyle.css',
			[ 'wp-content/cache/min/1-sibling/style.css' ]
		),

		'minifyExternalCssFileWithEncodedSlashesUnderHashedName' => $hashed_style(
			'http://external-domain.org/..%2f..%2f..%2fother-dir%2fstyle.css',
			'style',
			[
				'wp-content/other-dir/style.css',
				'wp-content/cache/min/1/..%2f..%2f..%2fother-dir%2fstyle.css',
			]
		),

		'minifyExternalCssFileWithExecutablePathSegmentUnderHashedName' => $hashed_style(
			'http://external-domain.org/path/file.php/style.css',
			'style',
			[ 'wp-content/cache/min/1/path/file.php/style.css' ],
			'path/file-php/'
		),

		'minifyExternalCssFileWithSiteLocalPathUnderHashedName' => $hashed_style(
			'http://external-domain.org/wp-content/themes/twentytwenty/style.css',
			'style',
			[ 'wp-content/cache/min/1/wp-content/themes/twentytwenty/style.css' ],
			'wp-content/themes/twentytwenty/'
		),

		'minifyExternalCssFileWithDotsInNameUnderSlug' => $hashed_style(
			'http://external-domain.org/path/library.php.min.css',
			'library-php.min',
			[ 'wp-content/cache/min/1/path/library.php.min.css' ],
			'path/'
		),

		'minifyExternalCssFileWithLongNameUnderCappedSlug' => $hashed_style(
			'http://external-domain.org/path/' . str_repeat( 'a', 49 ) . '.' . str_repeat( 'b', 20 ) . '.css',
			str_repeat( 'a', 49 ),
			[ 'wp-content/cache/min/1/path/' . str_repeat( 'a', 49 ) . '.' . str_repeat( 'b', 20 ) . '.css' ],
			'path/'
		),

		'minifyExternalCssFileWithEncodedAndUnicodeNameUnderSlug' => $hashed_style(
			'http://external-domain.org/path/%E2%9C%93-check%2Bplus.css',
			'check-plus',
			[ 'wp-content/cache/min/1/path/%E2%9C%93-check%2Bplus.css' ],
			'path/'
		),

		'minifyExternalCssFileWithEmptyNameUnderFixedName' => $hashed_style(
			'http://external-domain.org/path/.css',
			'asset',
			[ 'wp-content/cache/min/1/path/.css' ],
			'path/'
		),

		'minifyExternalCssFileKeepsVersionedNameAndFolders' => $hashed_style(
			'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css',
			'all.min',
			[ 'wp-content/cache/min/1/ajax/libs/font-awesome/6.5.1/css/all.min.css' ],
			'ajax/libs/font-awesome/6.5.1/css/'
		),

		'minifyExternalCssFileKeepsAtSignInPackageFolders' => $hashed_style(
			'https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick.css',
			'slick',
			[ 'wp-content/cache/min/1/npm/slick-carousel@1.8.1/slick/slick.css' ],
			'npm/slick-carousel@1.8.1/slick/'
		),
	],
];
