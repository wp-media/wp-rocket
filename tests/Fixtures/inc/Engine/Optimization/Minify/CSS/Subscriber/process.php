<?php
$css_response = [
	'body'     => <<<'CSS'
/*!
 *  Font Awesome 4.7.0 by @davegandy - http://fontawesome.io - @fontawesome
 */
@font-face {
	font-family: 'FontAwesome';
	src: url('../fonts/fontawesome-webfont.eot?v=4.7.0');
	src: url('../fonts/fontawesome-webfont.woff2?v=4.7.0') format('woff2'), url("../fonts/fontawesome-webfont.woff?v=4.7.0") format('woff');
	font-weight: normal;
	font-style: normal;
}
.fa {
	display: inline-block;
	font: normal normal normal 14px/1 FontAwesome;
	font-size: inherit;
	color: #ffffff;
	margin: 0px 0px 0px 0px;
	-webkit-font-smoothing: antialiased;
}
.fa-lg { font-size: 1.33333333em; line-height: 0.75em; vertical-align: -15%; }
.fa-glass:before { content: "\f000"; }
@media screen and (max-width: 768px) {
	.fa-2x { font-size: 2em !important; }
}
CSS
,
	'response' => [ 'code' => 200, 'message' => 'OK' ],
];

$html_error_body = '<!DOCTYPE html><html><head><style>body{display:none}</style></head><body>Error</body></html>';

// The valid integrity hash is computed from the mocked body, so the remote file is never downloaded.
$fontawesome_integrity = 'sha384-' . base64_encode( hash( 'sha384', $css_response['body'], true ) );

return [
	'vfs_dir' => 'wp-content/',

	'http' => [
		'https://stackpath.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css' => $css_response,
		'https://stackpath.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.css'     => $css_response,
		'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.2/css/fontawesome.css' => $css_response,
		'https://ajax.googleapis.com/ajax/libs/jqueryui/1.14.2/themes/smoothness/jquery-ui.css' => [
			'body'     => $html_error_body,
			'headers'  => [ 'content-type' => 'text/html; charset=UTF-8' ],
			'response' => [ 'code' => 404, 'message' => 'Not Found' ],
		],
		'https://cdn.example.net/assets/css/relative.css' => [
			'body'     => '.a{background:url(../img/a.png)}',
			'headers'  => [ 'content-type' => 'text/css' ],
			'response' => [ 'code' => 200, 'message' => 'OK' ],
		],
		'https://example.com/soft-404/style.css' => [
			'body'     => $html_error_body,
			'headers'  => [ 'content-type' => 'text/html; charset=UTF-8' ],
			'response' => [ 'code' => 200, 'message' => 'OK' ],
		],
	],

	'settings' => [
		'minify_css'             => 1,
		'minify_css_key'         => 123456,
		'minify_concatenate_css' => 0,
		'cdn'                    => 0,
		'cdn_cnames'             => [],
		'cdn_zone'               => [],
	],

	'test_data' => [

		'minifyCssFiles' => [
			'original' => '<html>
				<head>
					<title>Sample Page</title>
					<link rel="stylesheet" href="http://example.org/wp-content/themes/twentytwenty/style.css" type="text/css" media="all">
					<link rel="stylesheet" href="http://example.org/wp-content/plugins/hello-dolly/style.css">
					<link rel="stylesheet" href="http://example.org/wp-includes/css/dashicons.min.css">
					<link rel="stylesheet" href="http://example.org/wp-content/themes/twentytwenty/style-font-face.min.css">
					<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css">
		</head>
				<body>
				</body>
			</html>',

			'expected' => [
				'html'  => '<html>
					<head>
						<title>Sample Page</title>
						<link data-minify="1" rel="stylesheet" href="http://example.org/wp-content/cache/min/1/wp-content/themes/twentytwenty/style.css?ver={{mtime}}" type="text/css" media="all">
						<link data-minify="1" rel="stylesheet" href="http://example.org/wp-content/cache/min/1/wp-content/plugins/hello-dolly/style.css?ver={{mtime}}">
						<link rel="stylesheet" href="http://example.org/wp-includes/css/dashicons.min.css">
						<link data-minify="1" rel="stylesheet" href="http://example.org/wp-content/cache/min/1/wp-content/themes/twentytwenty/style-font-face.min.css?ver={{mtime}}">
						<link data-minify="1" rel="stylesheet" href="http://example.org/wp-content/cache/min/1/3rd-party/499b3ed2a6ddcf3ffddcfb451ff19aee/font-awesome/4.7.0/css/font-awesome.min.css?ver={{mtime}}">
					</head>
					<body>
					</body>
				</html>',
				'files' => [
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/style.css',
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/style.css.gz',
					'wp-content/cache/min/1/wp-content/plugins/hello-dolly/style.css',
					'wp-content/cache/min/1/wp-content/plugins/hello-dolly/style.css.gz',
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/style-font-face.min.css',
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/style-font-face.min.css.gz',
					'wp-content/cache/min/1/3rd-party/499b3ed2a6ddcf3ffddcfb451ff19aee/font-awesome/4.7.0/css/font-awesome.min.css',
					'wp-content/cache/min/1/3rd-party/499b3ed2a6ddcf3ffddcfb451ff19aee/font-awesome/4.7.0/css/font-awesome.min.css.gz',
				],
			],

			'settings' => [
				'cdn'                    => 0,
				'cdn_cnames'             => [],
				'cdn_zone'               => [],
			],
		],

		'minifyCssFilesWithIntegrity' => [
			'original' => '<html>
				<head>
					<title>Sample Page</title>
					<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.css" integrity="notvalid" type="text/css" media="all">
					<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.css" integrity="notvalidalgorithm-hashed">
					<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.css" integrity="sha384-notvalidhash">
					<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.2/css/fontawesome.css" integrity="' . $fontawesome_integrity . '">
		</head>
				<body>
				</body>
			</html>',

			'expected' => [
				'html'  => '<html>
					<head>
						<title>Sample Page</title>
						<link data-minify="1" rel="stylesheet" href="http://example.org/wp-content/cache/min/1/3rd-party/4304b48daa4b0d184a9549de8fdc7fa3/font-awesome/4.7.0/css/font-awesome.css?ver={{mtime}}" integrity="notvalid" type="text/css" media="all">
						<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.css" integrity="notvalidalgorithm-hashed">
						<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.css" integrity="sha384-notvalidhash">
						<link data-minify="1" rel="stylesheet" href="http://example.org/wp-content/cache/min/1/3rd-party/b98f28f27d6ad1ccf41a9ffc7d6481d4/ajax/libs/font-awesome/5.15.2/css/fontawesome.css?ver={{mtime}}">
					</head>
					<body>
					</body>
				</html>',
				'files' => [
					'wp-content/cache/min/1/3rd-party/4304b48daa4b0d184a9549de8fdc7fa3/font-awesome/4.7.0/css/font-awesome.css',
					'wp-content/cache/min/1/3rd-party/4304b48daa4b0d184a9549de8fdc7fa3/font-awesome/4.7.0/css/font-awesome.css.gz',
					'wp-content/cache/min/1/3rd-party/b98f28f27d6ad1ccf41a9ffc7d6481d4/ajax/libs/font-awesome/5.15.2/css/fontawesome.css',
					'wp-content/cache/min/1/3rd-party/b98f28f27d6ad1ccf41a9ffc7d6481d4/ajax/libs/font-awesome/5.15.2/css/fontawesome.css.gz',
				],
			],

			'settings' => [
				'cdn'                    => 0,
				'cdn_cnames'             => [],
				'cdn_zone'               => [],
			],
		],

		'minifyCssFilesWithRelativeUrls' => [
			'original' => '<html>
				<head>
					<title>Sample Page</title>
					<link rel="stylesheet" href="/wp-content/themes/twentytwenty/style.css" type="text/css" media="all">
					<link rel="stylesheet" href="/wp-content/plugins/hello-dolly/style.css">
					<link rel="stylesheet" href="/wp-includes/css/dashicons.min.css">
					<link rel="stylesheet" href="/wp-content/themes/twentytwenty/style-font-face.min.css">
					<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css">
		</head>
				<body>
				</body>
			</html>',

			'expected' => [
				'html'  => '<html>
					<head>
						<title>Sample Page</title>
						<link data-minify="1" rel="stylesheet" href="http://example.org/wp-content/cache/min/1/wp-content/themes/twentytwenty/style.css?ver={{mtime}}" type="text/css" media="all">
						<link data-minify="1" rel="stylesheet" href="http://example.org/wp-content/cache/min/1/wp-content/plugins/hello-dolly/style.css?ver={{mtime}}">
						<link rel="stylesheet" href="/wp-includes/css/dashicons.min.css">
						<link data-minify="1" rel="stylesheet" href="http://example.org/wp-content/cache/min/1/wp-content/themes/twentytwenty/style-font-face.min.css?ver={{mtime}}">
						<link data-minify="1" rel="stylesheet" href="http://example.org/wp-content/cache/min/1/3rd-party/499b3ed2a6ddcf3ffddcfb451ff19aee/font-awesome/4.7.0/css/font-awesome.min.css?ver={{mtime}}">
					</head>
					<body>
					</body>
				</html>',
				'files' => [
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/style.css',
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/style.css.gz',
					'wp-content/cache/min/1/wp-content/plugins/hello-dolly/style.css',
					'wp-content/cache/min/1/wp-content/plugins/hello-dolly/style.css.gz',
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/style-font-face.min.css',
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/style-font-face.min.css.gz',
					'wp-content/cache/min/1/3rd-party/499b3ed2a6ddcf3ffddcfb451ff19aee/font-awesome/4.7.0/css/font-awesome.min.css',
					'wp-content/cache/min/1/3rd-party/499b3ed2a6ddcf3ffddcfb451ff19aee/font-awesome/4.7.0/css/font-awesome.min.css.gz',
				],
			],

			'settings' => [
				'cdn'                    => 0,
				'cdn_cnames'             => [],
				'cdn_zone'               => [],
			],
		],

		'minifyCssFilesAndAddCDNCname' => [
			'original' => '<html>
				<head>
					<title>Sample Page</title>
					<link rel="stylesheet" href="http://example.org/wp-content/themes/twentytwenty/style.css" type="text/css" media="all">
					<link rel="stylesheet" href="http://example.org/wp-content/plugins/hello-dolly/style.css">
					<link rel="stylesheet" href="http://example.org/wp-includes/css/dashicons.min.css">
					<link rel="stylesheet" href="http://example.org/wp-content/themes/twentytwenty/style-font-face.min.css">
				</head>
				<body>
				</body>
			</html>',

			'expected' => [
				'html'  => '<html>
					<head>
						<title>Sample Page</title>
						<link data-minify="1" rel="stylesheet" href="https://123456.rocketcdn.me/wp-content/cache/min/1/wp-content/themes/twentytwenty/style.css?ver={{mtime}}" type="text/css" media="all">
						<link data-minify="1" rel="stylesheet" href="https://123456.rocketcdn.me/wp-content/cache/min/1/wp-content/plugins/hello-dolly/style.css?ver={{mtime}}">
						<link rel="stylesheet" href="http://example.org/wp-includes/css/dashicons.min.css">
						<link data-minify="1" rel="stylesheet" href="https://123456.rocketcdn.me/wp-content/cache/min/1/wp-content/themes/twentytwenty/style-font-face.min.css?ver={{mtime}}">

					</head>
					<body>
					</body>
				</html>',
				'files' => [
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/style.css',
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/style.css.gz',
					'wp-content/cache/min/1/wp-content/plugins/hello-dolly/style.css',
					'wp-content/cache/min/1/wp-content/plugins/hello-dolly/style.css.gz',
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/style-font-face.min.css',
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/style-font-face.min.css.gz',
				],
			],

			'settings' => [
				'cdn'                    => 1,
				'cdn_cnames'             => [
					'https://123456.rocketcdn.me',
				],
				'cdn_zone'               => [
					'all',
				],
			],
		],

		'minifyCssFIleWithCDNUrlAlready' => [
			'original' => '<html>
				<head>
					<title>Sample Page</title>
					<link rel="stylesheet" href="https://123456.rocketcdn.me/wp-content/themes/twentytwenty/style.css" type="text/css" media="all">
					<link rel="stylesheet" href="https://123456.rocketcdn.me/wp-content/plugins/hello-dolly/style.css">
					<link rel="stylesheet" href="https://123456.rocketcdn.me/wp-includes/css/dashicons.min.css">
					<link rel="stylesheet" href="https://123456.rocketcdn.me/wp-content/themes/twentytwenty/style-font-face.min.css">
				</head>
				<body>
				</body>
			</html>',

			'expected' => [
				'html'  => '<html>
					<head>
						<title>Sample Page</title>
						<link data-minify="1" rel="stylesheet" href="https://123456.rocketcdn.me/wp-content/cache/min/1/wp-content/themes/twentytwenty/style.css?ver={{mtime}}" type="text/css" media="all">
						<link data-minify="1" rel="stylesheet" href="https://123456.rocketcdn.me/wp-content/cache/min/1/wp-content/plugins/hello-dolly/style.css?ver={{mtime}}">
						<link rel="stylesheet" href="https://123456.rocketcdn.me/wp-includes/css/dashicons.min.css">
						<link data-minify="1" rel="stylesheet" href="https://123456.rocketcdn.me/wp-content/cache/min/1/wp-content/themes/twentytwenty/style-font-face.min.css?ver={{mtime}}">

					</head>
					<body>
					</body>
				</html>',
				'files' => [
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/style.css',
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/style.css.gz',
					'wp-content/cache/min/1/wp-content/plugins/hello-dolly/style.css',
					'wp-content/cache/min/1/wp-content/plugins/hello-dolly/style.css.gz',
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/style-font-face.min.css',
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/style-font-face.min.css.gz',
				],
			],

			'settings' => [
				'cdn'                    => 1,
				'cdn_cnames'             => [ 'https://123456.rocketcdn.me' ],
				'cdn_zone'               => [ 'all' ],
			],
		],

		'minifyCssFilesWithCDNUrlAndSubdirAlready' => [
			'original' => '<html>
				<head>
					<title>Sample Page</title>
					<link rel="stylesheet" href="https://123456.rocketcdn.me/cdnpath/wp-content/themes/twentytwenty/style.css" type="text/css" media="all">
					<link rel="stylesheet" href="https://123456.rocketcdn.me/cdnpath/wp-content/plugins/hello-dolly/style.css">
					<link rel="stylesheet" href="https://123456.rocketcdn.me/cdnpath/wp-includes/css/dashicons.min.css">
					<link rel="stylesheet" href="https://123456.rocketcdn.me/cdnpath/wp-content/themes/twentytwenty/style-font-face.min.css">

				</head>
				<body>
				</body>
			</html>',

			'expected' => [
				'html'  => '<html>
					<head>
						<title>Sample Page</title>
						<link data-minify="1" rel="stylesheet" href="https://123456.rocketcdn.me/cdnpath/wp-content/cache/min/1/wp-content/themes/twentytwenty/style.css?ver={{mtime}}" type="text/css" media="all">
						<link data-minify="1" rel="stylesheet" href="https://123456.rocketcdn.me/cdnpath/wp-content/cache/min/1/wp-content/plugins/hello-dolly/style.css?ver={{mtime}}">
						<link rel="stylesheet" href="https://123456.rocketcdn.me/cdnpath/wp-includes/css/dashicons.min.css">
						<link data-minify="1" rel="stylesheet" href="https://123456.rocketcdn.me/cdnpath/wp-content/cache/min/1/wp-content/themes/twentytwenty/style-font-face.min.css?ver={{mtime}}">

					</head>
					<body>
					</body>
				</html>',
				'files' => [
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/style.css',
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/style.css.gz',
					'wp-content/cache/min/1/wp-content/plugins/hello-dolly/style.css',
					'wp-content/cache/min/1/wp-content/plugins/hello-dolly/style.css.gz',
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/style-font-face.min.css',
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/style-font-face.min.css.gz',
				],
			],

			'settings' => [
				'cdn'                    => 1,
				'cdn_cnames'             => [ 'https://123456.rocketcdn.me/cdnpath' ],
				'cdn_zone'               => [ 'all' ],
			],
		],

		'shouldKeepExternalLinkWhenRemoteReturns404' => [
			'original' => '<html>
				<head>
					<title>Sample Page</title>
					<link rel="stylesheet" href="https://ajax.googleapis.com/ajax/libs/jqueryui/1.14.2/themes/smoothness/jquery-ui.css?ver=4.7.8" media="">
				</head>
				<body>
				</body>
			</html>',

			'expected' => [
				'html'  => '<html>
					<head>
						<title>Sample Page</title>
						<link rel="stylesheet" href="https://ajax.googleapis.com/ajax/libs/jqueryui/1.14.2/themes/smoothness/jquery-ui.css?ver=4.7.8" media="">
					</head>
					<body>
					</body>
				</html>',
				'files' => [],
			],

			'settings' => [
				'cdn'        => 0,
				'cdn_cnames' => [],
				'cdn_zone'   => [],
			],
		],

		'shouldKeepExternalLinkWhenRemoteIsServedAsHtml' => [
			'original' => '<html>
				<head>
					<title>Sample Page</title>
					<link rel="stylesheet" href="https://example.com/soft-404/style.css" media="all">
				</head>
				<body>
				</body>
			</html>',

			'expected' => [
				'html'  => '<html>
					<head>
						<title>Sample Page</title>
						<link rel="stylesheet" href="https://example.com/soft-404/style.css" media="all">
					</head>
					<body>
					</body>
				</html>',
				'files' => [],
			],

			'settings' => [
				'cdn'        => 0,
				'cdn_cnames' => [],
				'cdn_zone'   => [],
			],
		],
		'minifyExternalCssFileWithRelativeUrlUnderHashedName' => [
			'original' => '<html>
				<head>
					<title>Sample Page</title>
					<link rel="stylesheet" href="https://cdn.example.net/assets/css/relative.css" media="all">
				</head>
				<body>
				</body>
			</html>',

			'expected' => [
				'html'  => '<html>
					<head>
						<title>Sample Page</title>
						<link data-minify="1" rel="stylesheet" href="http://example.org/wp-content/cache/min/1/3rd-party/f307cf8f2eac0bfec26e4393457698c9/assets/css/relative.css?ver={{mtime}}" media="all">
					</head>
					<body>
					</body>
				</html>',
				'files' => [
					'wp-content/cache/min/1/3rd-party/f307cf8f2eac0bfec26e4393457698c9/assets/css/relative.css',
					'wp-content/cache/min/1/3rd-party/f307cf8f2eac0bfec26e4393457698c9/assets/css/relative.css.gz',
				],
				'css'   => '.a{background:url(https://cdn.example.net/assets/css/../img/a.png)}',
			],

			'settings' => [
				'cdn'        => 0,
				'cdn_cnames' => [],
				'cdn_zone'   => [],
			],
		],
	],
];
