<?php

$scripts = new WP_Scripts();
wp_default_scripts( $scripts );

$jquery_path = $scripts->registered['jquery-core']->src;
$timenow = time();

$js_response = [
	'body'     => <<<'JS'
/*!
 * Bootstrap v4.5.1 (https://getbootstrap.com/)
 */
(function (global, factory) {
	// Module wrapper.
	typeof exports === 'object' && typeof module !== 'undefined' ? factory(exports) : (global = global || self, factory(global.bootstrap = {}));
}(this, function (exports) {
	'use strict';
	var VERSION = "4.5.1";
	var TRANSITION_END = /transitionend/i;
	function toType(obj) {
		if (obj === null || typeof obj === 'undefined') {
			return "" + obj;
		}
		return {}.toString.call(obj).match(/\s([a-z]+)/i)[1].toLowerCase();
	}
	exports.VERSION = VERSION;
	exports.toType = toType;
	exports.isTransitionEnd = function (name) { return TRANSITION_END.test(name); };
}));
JS
,
	'response' => [ 'code' => 200, 'message' => 'OK' ],
];

$js_html_response = array_merge(
	$js_response,
	[ 'headers' => [ 'content-type' => 'text/html; charset=UTF-8' ] ]
);

$not_found_response = [
	'body'     => '<!DOCTYPE html><html><head><style>body{display:none}</style></head><body>Not found</body></html>',
	'headers'  => [ 'content-type' => 'text/html; charset=UTF-8' ],
	'response' => [ 'code' => 404, 'message' => 'Not Found' ],
];

// The valid integrity hash is computed from the mocked body, so the remote file is never downloaded.
$bootstrap_integrity = 'sha384-' . base64_encode( hash( 'sha384', $js_response['body'], true ) );

return [
	'vfs_dir' => 'wp-content/',

	'http' => [
		'https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/4.5.0/js/bootstrap.js' => $js_response,
		'https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/4.5.1/js/bootstrap.js' => $js_response,
		'https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/4.6.0/js/bootstrap.js' => $js_html_response,
		'https://cdnjs.cloudflare.com/ajax/libs/missing/1.0.0/missing.min.js'            => $not_found_response,
		'https://cdnjs.cloudflare.com/ajax/libs/loader.php?file=lib.js'          => $js_response,
	],

	'settings' => [
		'minify_concatenate_js' => 0,
		'cdn'                   => 0,
		'cdn_cnames'            => [],
		'cdn_zone'              => [],
		'defer_all_js'          => 0,
	],

	'test_data' => [

		'minifyJSFile' => [
			// Test Data: Original JS files.
			'original' =>
				'<html>
				<head>
					<title>Sample Page</title>
					<script type="text/javascript" src="http://example.org/wp-content/themes/twentytwenty/assets/script.js"></script>
					<script type="text/javascript" src="http://example.org/wp-content/plugins/hello-dolly/script.js"></script>
					<script type="text/javascript" src="http://example.org' . $jquery_path . '"></script>
					<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/4.5.0/js/bootstrap.js"></script>
				</head>
				<body>
				</body>
			</html>',
			'expected' => [
				'html' => '<html>
					<head>
						<title>Sample Page</title>
						<script data-minify="1" type="text/javascript" src="http://example.org/wp-content/cache/min/1/wp-content/themes/twentytwenty/assets/script.js?ver={{mtime}}"></script>
						<script data-minify="1" type="text/javascript" src="http://example.org/wp-content/cache/min/1/wp-content/plugins/hello-dolly/script.js?ver={{mtime}}"></script>
						<script type="text/javascript" src="http://example.org' . $jquery_path . '"></script>
						<script data-minify="1" type="text/javascript" src="http://example.org/wp-content/cache/min/1/3rd-party/6aad3c3da49a665c4e311696e3352b29/ajax/libs/twitter-bootstrap/4.5.0/js/bootstrap.js?ver={{mtime}}"></script>
					</head>
					<body>
					</body>
				</html>',
				'files' => [
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/assets/script.js',
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/assets/script.js.gz',
					'wp-content/cache/min/1/wp-content/plugins/hello-dolly/script.js',
					'wp-content/cache/min/1/wp-content/plugins/hello-dolly/script.js.gz',
					'wp-content/cache/min/1/3rd-party/6aad3c3da49a665c4e311696e3352b29/ajax/libs/twitter-bootstrap/4.5.0/js/bootstrap.js',
					'wp-content/cache/min/1/3rd-party/6aad3c3da49a665c4e311696e3352b29/ajax/libs/twitter-bootstrap/4.5.0/js/bootstrap.js.gz',
				],
			],
			'settings' => [
				'minify_concatenate_js' => 0,
				'cdn'                   => 0,
				'cdn_cnames'            => [],
				'cdn_zone'              => [],
				'defer_all_js'          => 0,
			],
		],

		'minifyJSFileWithIntegrity' => [
			// Test Data: Original JS files.
			'original' => '<html>
				<head>
					<title>Sample Page</title>
					<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/4.5.0/js/bootstrap.js" integrity="notvalid"></script>
					<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/4.5.0/js/bootstrap.js" integrity="notvalidalgorithm-hashed"></script>
					<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/4.5.0/js/bootstrap.js" integrity="sha384-notvalidhash"></script>
					<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/4.5.1/js/bootstrap.js" integrity="' . $bootstrap_integrity . '"></script>
				</head>
				<body>
				</body>
			</html>',
			'expected' => [
				'html'  => '<html>
					<head>
						<title>Sample Page</title>
						<script data-minify="1" type="text/javascript" src="http://example.org/wp-content/cache/min/1/3rd-party/6aad3c3da49a665c4e311696e3352b29/ajax/libs/twitter-bootstrap/4.5.0/js/bootstrap.js?ver={{mtime}}" integrity="notvalid"></script>
						<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/4.5.0/js/bootstrap.js" integrity="notvalidalgorithm-hashed"></script>
						<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/4.5.0/js/bootstrap.js" integrity="sha384-notvalidhash"></script>
						<script data-minify="1" type="text/javascript" src="http://example.org/wp-content/cache/min/1/3rd-party/7d8d46808f866b126d867721c6fde86d/ajax/libs/twitter-bootstrap/4.5.1/js/bootstrap.js?ver={{mtime}}"></script>
					</head>
					<body>
					</body>
				</html>',
				'files' => [
					'wp-content/cache/min/1/3rd-party/6aad3c3da49a665c4e311696e3352b29/ajax/libs/twitter-bootstrap/4.5.0/js/bootstrap.js',
					'wp-content/cache/min/1/3rd-party/6aad3c3da49a665c4e311696e3352b29/ajax/libs/twitter-bootstrap/4.5.0/js/bootstrap.js.gz',
					'wp-content/cache/min/1/3rd-party/7d8d46808f866b126d867721c6fde86d/ajax/libs/twitter-bootstrap/4.5.1/js/bootstrap.js',
					'wp-content/cache/min/1/3rd-party/7d8d46808f866b126d867721c6fde86d/ajax/libs/twitter-bootstrap/4.5.1/js/bootstrap.js.gz',
				],
			],
			'settings' => [
				'minify_concatenate_js' => 0,
				'cdn'                   => 0,
				'cdn_cnames'            => [],
				'cdn_zone'              => [],
				'defer_all_js'          => 0,
			],
		],

		'minifyJSFileForGoogleCSE' => [
			// Test Data: Original JS files.
			'original' => '<html>
				<head>
					<title>Sample Page</title>
					<script type="text/javascript" src="https://cse.google.com/cse.js?cx=xxx:xxx"></script>
				</head>
				<body>
				</body>
			</html>',
			'expected' => [
				'html'  => '<html>
					<head>
						<title>Sample Page</title>
						<script type="text/javascript" src="https://cse.google.com/cse.js?cx=xxx:xxx"></script>
					</head>
					<body>
					</body>
				</html>',
				'files' => [],
			],
			'settings' => [
				'minify_concatenate_js' => 0,
				'cdn'                   => 0,
				'cdn_cnames'            => [],
				'cdn_zone'              => [],
				'defer_all_js'          => 0,
			],
		],

		'minifyJSFilesToCDNUrl' => [
			'original' => '<html>
				<head>
					<title>Sample Page</title>
					<script type="text/javascript" src="http://example.org/wp-content/themes/twentytwenty/assets/script.js"></script>
					<script type="text/javascript" src="http://example.org/wp-content/plugins/hello-dolly/script.js"></script>
					<script type="text/javascript" src="http://example.org' . $jquery_path . '"></script>
				</head>
				<body>
				</body>
			</html>',
			'expected' => [
				'html'  => '<html>
					<head>
						<title>Sample Page</title>
						<script data-minify="1" type="text/javascript" src="https://123456.rocketcdn.me/wp-content/cache/min/1/wp-content/themes/twentytwenty/assets/script.js?ver={{mtime}}"></script>
						<script data-minify="1" type="text/javascript" src="https://123456.rocketcdn.me/wp-content/cache/min/1/wp-content/plugins/hello-dolly/script.js?ver={{mtime}}"></script>
						<script type="text/javascript" src="http://example.org' . $jquery_path . '"></script>
					</head>
					<body>
					</body>
				</html>',
				'files'   => [
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/assets/script.js',
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/assets/script.js.gz',
					'wp-content/cache/min/1/wp-content/plugins/hello-dolly/script.js',
					'wp-content/cache/min/1/wp-content/plugins/hello-dolly/script.js.gz',
				],
			],
			'settings' => [
				'minify_concatenate_js' => 0,
				'cdn'                   => 1,
				'cdn_cnames'            => [ 'https://123456.rocketcdn.me' ],
				'cdn_zone'              => [ 'all' ],
				'defer_all_js'          => 0,
			],
		],

		'shouldMinifyJSFilesWithCDNUrl_withoutSubdir' => [
			// Test Data: Original JS files.
			'original' => '<html>
				<head>
					<title>Sample Page</title>
					<script type="text/javascript" src="https://123456.rocketcdn.me/wp-content/themes/twentytwenty/assets/script.js"></script>
					<script type="text/javascript" src="https://123456.rocketcdn.me/wp-content/plugins/hello-dolly/script.js"></script>
					<script type="text/javascript" src="https://123456.rocketcdn.me' . $jquery_path . '"></script>
				</head>
				<body>
				</body>
			</html>',
			'expected' => [
				'html'  => '<html>
					<head>
						<title>Sample Page</title>
						<script data-minify="1" type="text/javascript" src="https://123456.rocketcdn.me/wp-content/cache/min/1/wp-content/themes/twentytwenty/assets/script.js?ver={{mtime}}"></script>
						<script data-minify="1" type="text/javascript" src="https://123456.rocketcdn.me/wp-content/cache/min/1/wp-content/plugins/hello-dolly/script.js?ver={{mtime}}"></script>
						<script type="text/javascript" src="https://123456.rocketcdn.me' . $jquery_path . '"></script>
					</head>
					<body>
					</body>
				</html>',
				'files' => [
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/assets/script.js',
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/assets/script.js.gz',
					'wp-content/cache/min/1/wp-content/plugins/hello-dolly/script.js',
					'wp-content/cache/min/1/wp-content/plugins/hello-dolly/script.js.gz',
				],
			],
			'settings' => [
				'minify_concatenate_js' => 0,
				'cdn'                   => 1,
				'cdn_cnames'            => [ 'https://123456.rocketcdn.me' ],
				'cdn_zone'              => [ 'all' ],
				'defer_all_js'          => 0,
			],
		],

		'shouldMinifyJSFilesWithCDNUrlWithSubDir' => [
			'original' =>'<html>
				<head>
					<title>Sample Page</title>
					<script type="text/javascript" src="http://example.org/wp-content/themes/twentytwenty/assets/script.js"></script>
					<script type="text/javascript" src="http://example.org/wp-content/plugins/hello-dolly/script.js"></script>
					<script type="text/javascript" src="http://example.org' . $jquery_path . '"></script>
				</head>
				<body>
				</body>
			</html>',
			'expected' => [
				'html'  => '<html>
					<head>
						<title>Sample Page</title>
						<script data-minify="1" type="text/javascript" src="https://123456.rocketcdn.me/cdnpath/wp-content/cache/min/1/wp-content/themes/twentytwenty/assets/script.js?ver={{mtime}}"></script>
						<script data-minify="1" type="text/javascript" src="https://123456.rocketcdn.me/cdnpath/wp-content/cache/min/1/wp-content/plugins/hello-dolly/script.js?ver={{mtime}}"></script>
						<script type="text/javascript" src="http://example.org' . $jquery_path . '"></script>
					</head>
					<body>
					</body>
				</html>',
				'files' => [
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/assets/script.js',
					'wp-content/cache/min/1/wp-content/themes/twentytwenty/assets/script.js.gz',
					'wp-content/cache/min/1/wp-content/plugins/hello-dolly/script.js',
					'wp-content/cache/min/1/wp-content/plugins/hello-dolly/script.js.gz',
				],
			],
			[
				'minify_concatenate_js' => 0,
				'cdn'                   => 1,
				'cdn_cnames'            => [ 'https://123456.rocketcdn.me/cdnpath' ],
				'cdn_zone'              => [ 'all' ],
				'defer_all_js'          => 0,
			],
		],

		'shouldCombineJSFiles_whenNoCDN' => [
			'original' => '<html>
				<head>
					<title>Sample Page</title>
					<script type="text/javascript" src="http://example.org/wp-content/themes/twentytwenty/assets/script.js"></script>
					<script type="text/javascript" src="http://example.org/wp-content/plugins/hello-dolly/script.js"></script>
					<script type="text/javascript" src="http://example.org' . $jquery_path . '"></script>
					<script>
					document.getElementById("demo").innerHTML = "Hello JavaScript!";
					</script>
					<script>
					nonce = "nonce";
					</script>
				</head>
				<body>
				</body>
			</html>',
			'expected' => [
				'html'  => '<html>
					<head>
						<title>Sample Page</title>
						<script>
						nonce = "nonce";
						</script>
					</head>
					<body>
					<script src="http://example.org/wp-content/cache/min/1/f819bcaed244d53d3b4ffc4c5cc0efdc.js" data-minify="1"></script>
					</body>
				</html>',
				'files'   => [
					'wp-content/cache/min/1/f819bcaed244d53d3b4ffc4c5cc0efdc.js',
					'wp-content/cache/min/1/f819bcaed244d53d3b4ffc4c5cc0efdc.js.gz',
				],
			],
			'settings' => [
				'minify_concatenate_js' => 1,
				'cdn'                   => 0,
				'cdn_cnames'            => [],
				'cdn_zone'              => [],
				'defer_all_js'          => 0,
			],
		],

		'shouldCombineJSFilesToCDNUrl' => [
			'original' => '<html>
				<head>
					<title>Sample Page</title>
					<script type="text/javascript" src="http://example.org/wp-content/themes/twentytwenty/assets/script.js"></script>
					<script type="text/javascript" src="http://example.org/wp-content/plugins/hello-dolly/script.js"></script>
					<script type="text/javascript" src="http://example.org' . $jquery_path . '"></script>
					<script>
					document.getElementById("demo").innerHTML = "Hello JavaScript!";
					</script>
					<script>
					nonce = "nonce";
					</script>
				</head>
				<body>
				</body>
			</html>',

			'expected' => [
				'html'  => '<html>
					<head>
						<title>Sample Page</title>
						<script>
						nonce = "nonce";
						</script>
					</head>
					<body>
					<script src="https://123456.rocketcdn.me/wp-content/cache/min/1/f819bcaed244d53d3b4ffc4c5cc0efdc.js" data-minify="1"></script>
					</body>
				</html>',
				'files' => [
					'wp-content/cache/min/1/f819bcaed244d53d3b4ffc4c5cc0efdc.js',
					'wp-content/cache/min/1/f819bcaed244d53d3b4ffc4c5cc0efdc.js.gz',
				],
			],

			'settings' => [
				'minify_concatenate_js' => 1,
				'cdn'                   => 1,
				'cdn_cnames'            => [ 'https://123456.rocketcdn.me' ],
				'cdn_zone'              => [ 'all' ],
				'defer_all_js'          => 0,
			],
		],

		'shouldCombineJSFilesWithDefer' => [
			'original' => '<html>
				<head>
					<title>Sample Page</title>
					<script type="text/javascript" src="http://example.org/wp-content/themes/twentytwenty/assets/script.js"></script>
					<script type="text/javascript" src="http://example.org/wp-content/plugins/hello-dolly/script.js"></script>
					<script type="text/javascript" src="http://example.org' . $jquery_path . '"></script>
					<script>
					document.getElementById("demo").innerHTML = "Hello JavaScript!";
					</script>
					<script>
					nonce = "nonce";
					</script>
				</head>
				<body>
				</body>
			</html>',

			'expected' => [
				'html'  => '<html>
					<head>
						<title>Sample Page</title>
						<script type="text/javascript" src="http://example.org' . $jquery_path . '"></script>
						<script>
						nonce = "nonce";
						</script>
					</head>
					<body>
					<script src="http://example.org/wp-content/cache/min/1/1100e4606ab35f45752eb8c3c8da0427.js" data-minify="1"></script>
					</body>
				</html>',
				'files' => [
					'wp-content/cache/min/1/1100e4606ab35f45752eb8c3c8da0427.js',
					'wp-content/cache/min/1/1100e4606ab35f45752eb8c3c8da0427.js.gz',
				],
			],

			'settings' => [
				'minify_concatenate_js' => 1,
				'cdn'                   => 0,
				'cdn_cnames'            => [ ],
				'cdn_zone'              => [ ],
				'defer_all_js'          => 1,
			],
		],

		'shouldCombineJSFilesWithDeferAndExternalJQueryLibrary' => [
			'original' => '<html>
				<head>
					<title>Sample Page</title>
					<script type="text/javascript" src="http://example.org/wp-content/themes/twentytwenty/assets/script.js"></script>
					<script type="text/javascript" src="http://example.org/wp-content/plugins/hello-dolly/script.js"></script>
					<script type="text/javascript" src="http://example.org' . $jquery_path . '"></script>
					<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.5.1/jquery.js"></script>
					<script>
					document.getElementById("demo").innerHTML = "Hello JavaScript!";
					</script>
					<script>
					nonce = "nonce";
					</script>
				</head>
				<body>
				</body>
			</html>',

			'expected' => [
				'html'  => '<html>
					<head>
						<title>Sample Page</title>
						<script type="text/javascript" src="http://example.org' . $jquery_path . '"></script>
						<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.5.1/jquery.js"></script>
						<script>
						nonce = "nonce";
						</script>
					</head>
					<body>
					<script src="http://example.org/wp-content/cache/min/1/1100e4606ab35f45752eb8c3c8da0427.js" data-minify="1"></script>
					</body>
				</html>',
				'files' => [
					'wp-content/cache/min/1/1100e4606ab35f45752eb8c3c8da0427.js',
					'wp-content/cache/min/1/1100e4606ab35f45752eb8c3c8da0427.js.gz',
				],
			],

			'settings' => [
				'minify_concatenate_js' => 1,
				'cdn'                   => 0,
				'cdn_cnames'            => [ ],
				'cdn_zone'              => [ ],
				'defer_all_js'          => 1,
			],
		],

		'shouldCombineJSWithCdnFilesWithDefer' => [
			'original' => '<html>
				<head>
					<title>Sample Page</title>
					<script type="text/javascript" src="http://example.org/wp-content/themes/twentytwenty/assets/script.js"></script>
					<script type="text/javascript" src="http://example.org/wp-content/plugins/hello-dolly/script.js"></script>
					<script type="text/javascript" src="http://example.org' . $jquery_path . '"></script>
					<script>
					document.getElementById("demo").innerHTML = "Hello JavaScript!";
					</script>
					<script>
					nonce = "nonce";
					</script>
				</head>
				<body>
				</body>
			</html>',

			'expected' => [
				'html'  => '<html>
					<head>
						<title>Sample Page</title>
						<script type="text/javascript" src="http://example.org' . $jquery_path . '"></script>
						<script>
						nonce = "nonce";
						</script>
					</head>
					<body>
					<script src="https://123456.rocketcdn.me/wp-content/cache/min/1/1100e4606ab35f45752eb8c3c8da0427.js" data-minify="1"></script>
					</body>
				</html>',
				'files' => [
					'wp-content/cache/min/1/1100e4606ab35f45752eb8c3c8da0427.js',
					'wp-content/cache/min/1/1100e4606ab35f45752eb8c3c8da0427.js.gz',
				],
			],

			'settings' => [
				'minify_concatenate_js' => 1,
				'cdn'                   => 1,
				'cdn_cnames'            => [ 'https://123456.rocketcdn.me' ],
				'cdn_zone'              => [ 'all' ],
				'defer_all_js'          => 1,
			],
		],

		'shouldCombineJSFilesWithCDNUrlWithDeferAndExternalJQueryLibrary' => [
			'original' => '<html>
				<head>
					<title>Sample Page</title>
					<script type="text/javascript" src="http://example.org/wp-content/themes/twentytwenty/assets/script.js"></script>
					<script type="text/javascript" src="http://example.org/wp-content/plugins/hello-dolly/script.js"></script>
					<script type="text/javascript" src="http://example.org' . $jquery_path . '"></script>
					<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.5.1/jquery.js"></script>
					<script>
					document.getElementById("demo").innerHTML = "Hello JavaScript!";
					</script>
					<script>
					nonce = "nonce";
					</script>
				</head>
				<body>
				</body>
			</html>',

			'expected' => [
				'html'  => '<html>
					<head>
						<title>Sample Page</title>
						<script type="text/javascript" src="http://example.org' . $jquery_path . '"></script>
						<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.5.1/jquery.js"></script>
						<script>
						nonce = "nonce";
						</script>
					</head>
					<body>
					<script src="https://123456.rocketcdn.me/wp-content/cache/min/1/1100e4606ab35f45752eb8c3c8da0427.js" data-minify="1"></script>
					</body>
				</html>',
				'files' => [
					'wp-content/cache/min/1/1100e4606ab35f45752eb8c3c8da0427.js',
					'wp-content/cache/min/1/1100e4606ab35f45752eb8c3c8da0427.js.gz',
				],
			],

			'settings' => [
				'minify_concatenate_js' => 1,
				'cdn'                   => 1,
				'cdn_cnames'            => [ 'https://123456.rocketcdn.me' ],
				'cdn_zone'              => [ 'all' ],
				'defer_all_js'          => 1,
			],
		],

		'shouldCombineJSfilesWithCDNUrlAndNoSubDir' => [
			'original' => '<html>
				<head>
					<title>Sample Page</title>
					<script type="text/javascript" src="https://123456.rocketcdn.me/wp-content/themes/twentytwenty/assets/script.js"></script>
					<script type="text/javascript" src="https://123456.rocketcdn.me/wp-content/plugins/hello-dolly/script.js"></script>
					<script type="text/javascript" src="https://123456.rocketcdn.me' . $jquery_path . '"></script>
					<script>
					document.getElementById("demo").innerHTML = "Hello JavaScript!";
					</script>
					<script>
					nonce = "nonce";
					</script>
				</head>
				<body>
				</body>
			</html>',

			'expected' => [
				'html'  => '<html>
					<head>
						<title>Sample Page</title>
						<script>
						nonce = "nonce";
						</script>
					</head>
					<body>
					<script src="https://123456.rocketcdn.me/wp-content/cache/min/1/f819bcaed244d53d3b4ffc4c5cc0efdc.js" data-minify="1"></script>
					</body>
				</html>',
				'files' => [
					'wp-content/cache/min/1/f819bcaed244d53d3b4ffc4c5cc0efdc.js',
					'wp-content/cache/min/1/f819bcaed244d53d3b4ffc4c5cc0efdc.js.gz',
				],
			],

			'settings' => [
				'minify_concatenate_js' => 1,
				'cdn'                   => 1,
				'cdn_cnames'            => [ 'https://123456.rocketcdn.me' ],
				'cdn_zone'              => [ 'all' ],
				'defer_all_js'          => 0,
			],
		],

		'combineJSFilesWithCDNUrlWithSubdir' => [
			// Test Data: Original JS files.
			'original' => '<html>
				<head>
					<title>Sample Page</title>
					<script type="text/javascript" src="https://123456.rocketcdn.me/cdnpath/wp-content/themes/twentytwenty/assets/script.js"></script>
					<script type="text/javascript" src="https://123456.rocketcdn.me/cdnpath/wp-content/plugins/hello-dolly/script.js"></script>
					<script type="text/javascript" src="https://123456.rocketcdn.me/cdnpath' . $jquery_path . '"></script>
					<script>
					document.getElementById("demo").innerHTML = "Hello JavaScript!";
					</script>
					<script>
					nonce = "nonce";
					</script>
				</head>
				<body>
				</body>
			</html>',

			'expected' => [
				'html'  => '<html>
					<head>
						<title>Sample Page</title>
						<script>
						nonce = "nonce";
						</script>
					</head>
					<body>
					<script src="https://123456.rocketcdn.me/cdnpath/wp-content/cache/min/1/f819bcaed244d53d3b4ffc4c5cc0efdc.js" data-minify="1"></script>
					</body>
				</html>',
				'files' => [
					'wp-content/cache/min/1/f819bcaed244d53d3b4ffc4c5cc0efdc.js',
					'wp-content/cache/min/1/f819bcaed244d53d3b4ffc4c5cc0efdc.js.gz',
				],
			],

			'settings' => [
				'minify_concatenate_js' => 1,
				'cdn'                   => 1,
				'cdn_cnames'            => [ 'https://123456.rocketcdn.me/cdnpath' ],
				'cdn_zone'              => [ 'all' ],
				'defer_all_js'          => 0,
			],
		],

		'shouldKeepExternalJSTagWhenRemoteReturns404' => [
			'original' => '<html>
				<head>
					<title>Sample Page</title>
					<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/missing/1.0.0/missing.min.js"></script>
				</head>
				<body>
				</body>
			</html>',
			'expected' => [
				'html'  => '<html>
					<head>
						<title>Sample Page</title>
						<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/missing/1.0.0/missing.min.js"></script>
					</head>
					<body>
					</body>
				</html>',
				'files' => [],
			],
			'settings' => [
				'minify_concatenate_js' => 0,
				'cdn'                   => 0,
				'cdn_cnames'            => [],
				'cdn_zone'              => [],
				'defer_all_js'          => 0,
			],
		],

		'shouldMinifyJSServedAsHtml' => [
			'original' => '<html>
				<head>
					<title>Sample Page</title>
					<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/4.6.0/js/bootstrap.js"></script>
				</head>
				<body>
				</body>
			</html>',
			'expected' => [
				'html'  => '<html>
					<head>
						<title>Sample Page</title>
						<script data-minify="1" type="text/javascript" src="http://example.org/wp-content/cache/min/1/3rd-party/299807991633e91007070c32225ec8de/ajax/libs/twitter-bootstrap/4.6.0/js/bootstrap.js?ver={{mtime}}"></script>
					</head>
					<body>
					</body>
				</html>',
				'files' => [
					'wp-content/cache/min/1/3rd-party/299807991633e91007070c32225ec8de/ajax/libs/twitter-bootstrap/4.6.0/js/bootstrap.js',
					'wp-content/cache/min/1/3rd-party/299807991633e91007070c32225ec8de/ajax/libs/twitter-bootstrap/4.6.0/js/bootstrap.js.gz',
				],
			],
			'settings' => [
				'minify_concatenate_js' => 0,
				'cdn'                   => 0,
				'cdn_cnames'            => [],
				'cdn_zone'              => [],
				'defer_all_js'          => 0,
			],
		],

		'shouldCombineJSFilesAndKeepExternalJSReturning404' => [
			'original' => '<html>
				<head>
					<title>Sample Page</title>
					<script type="text/javascript" src="http://example.org/wp-content/themes/twentytwenty/assets/script.js"></script>
					<script type="text/javascript" src="http://example.org/wp-content/plugins/hello-dolly/script.js"></script>
					<script type="text/javascript" src="http://example.org' . $jquery_path . '"></script>
					<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/missing/1.0.0/missing.min.js"></script>
					<script>
					document.getElementById("demo").innerHTML = "Hello JavaScript!";
					</script>
					<script>
					nonce = "nonce";
					</script>
				</head>
				<body>
				</body>
			</html>',
			'expected' => [
				'html'  => '<html>
					<head>
						<title>Sample Page</title>
						<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/missing/1.0.0/missing.min.js"></script>
						<script>
						nonce = "nonce";
						</script>
					</head>
					<body>
					<script src="http://example.org/wp-content/cache/min/1/f819bcaed244d53d3b4ffc4c5cc0efdc.js" data-minify="1"></script>
					</body>
				</html>',
				'files'   => [
					'wp-content/cache/min/1/f819bcaed244d53d3b4ffc4c5cc0efdc.js',
					'wp-content/cache/min/1/f819bcaed244d53d3b4ffc4c5cc0efdc.js.gz',
				],
			],
			'settings' => [
				'minify_concatenate_js' => 1,
				'cdn'                   => 0,
				'cdn_cnames'            => [],
				'cdn_zone'              => [],
				'defer_all_js'          => 0,
			],
		],

		'shouldCombineJSServedAsHtml' => [
			'original' => '<html>
				<head>
					<title>Sample Page</title>
					<script type="text/javascript" src="http://example.org/wp-content/themes/twentytwenty/assets/script.js"></script>
					<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/4.6.0/js/bootstrap.js"></script>
				</head>
				<body>
				</body>
			</html>',
			'expected' => [
				'html'  => '<html>
					<head>
						<title>Sample Page</title>
					</head>
					<body>
					<script src="http://example.org/wp-content/cache/min/1/e725b5c6071c2f2c2bb8e6b20499029a.js" data-minify="1"></script>
					</body>
				</html>',
				'files'   => [
					'wp-content/cache/min/1/e725b5c6071c2f2c2bb8e6b20499029a.js',
					'wp-content/cache/min/1/e725b5c6071c2f2c2bb8e6b20499029a.js.gz',
				],
			],
			'settings' => [
				'minify_concatenate_js' => 1,
				'cdn'                   => 0,
				'cdn_cnames'            => [],
				'cdn_zone'              => [],
				'defer_all_js'          => 0,
			],
		],
		'shouldCombineExternalJSWithExtensionOnlyInQueryUnderHashedName' => [
			'original' => '<html>
				<head>
					<title>Sample Page</title>
					<script type="text/javascript" src="http://example.org/wp-content/themes/twentytwenty/assets/script.js"></script>
					<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/loader.php?file=lib.js"></script>
				</head>
				<body>
				</body>
			</html>',
			'expected' => [
				'html'  => '<html>
					<head>
						<title>Sample Page</title>
					</head>
					<body>
					<script src="http://example.org/wp-content/cache/min/1/e725b5c6071c2f2c2bb8e6b20499029a.js" data-minify="1"></script>
					</body>
				</html>',
				'files'   => [
					'wp-content/cache/min/3rd-party/d9f8355bcf9394fde331496d74aee7e0.js',
					'wp-content/cache/min/1/e725b5c6071c2f2c2bb8e6b20499029a.js',
				],
			],
			'settings' => [
				'minify_concatenate_js' => 1,
				'cdn'                   => 0,
				'cdn_cnames'            => [],
				'cdn_zone'              => [],
				'defer_all_js'          => 0,
			],
		],
	],
];
