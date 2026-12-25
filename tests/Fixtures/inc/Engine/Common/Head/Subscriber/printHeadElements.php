<?php

return [
	'testShouldReturnContentWhenNoItems' => [
		'config'   => [
			'content' => '<title>x</title>',
			'items'   => [],
		],
		'expected' => '<title>x</title>',
	],
	'testShouldEscapeAttributesOnce' => [
		'config'   => [
			'content' => '',
			'items'   => [
				[
					'open_tag' => '<link',
					'rel'      => 'stylesheet',
					'href'     => 'https://example.org/a.css?a=1&b=2',
				],
			],
		],
		'expected' => "\n" . '<link href="https://example.org/a.css?a=1&amp;b=2" rel="stylesheet">',
	],
	'testShouldEscapeHostedFontsParametersAttribute' => [
		'config'   => [
			'content' => '',
			'items'   => [
				[
					'open_tag'                      => '<link',
					'rel'                           => 'stylesheet',
					'href'                          => 'http://example.org/wp-content/cache/fonts/1/google-fonts/css/a/b/c/d.css',
					'data-wpr-hosted-gf-parameters' => 'family=Roboto"x&display=swap',
				],
			],
		],
		'expected' => "\n" . '<link data-wpr-hosted-gf-parameters="family=Roboto&quot;x&display=swap" href="http://example.org/wp-content/cache/fonts/1/google-fonts/css/a/b/c/d.css" rel="stylesheet">',
	],
	'testShouldEscapeHostedFontsParametersOnStyleTag' => [
		'config'   => [
			'content' => '',
			'items'   => [
				[
					'open_tag'                      => '<style',
					'data-wpr-hosted-gf-parameters' => 'family=Lato<x&display=swap',
					'inner_content'                 => 'body{}',
					'close_tag'                     => '</style>',
				],
			],
		],
		'expected' => "\n" . '<style data-wpr-hosted-gf-parameters="family=Lato&lt;x&display=swap">body{}</style>',
	],
	'testShouldSkipDuplicateItems' => [
		'config'   => [
			'content' => '',
			'items'   => [
				[
					'open_tag' => '<link',
					'rel'      => 'preload',
					'href'     => 'https://example.org/a.png',
				],
				[
					'open_tag' => '<link',
					'rel'      => 'preload',
					'href'     => 'https://example.org/a.png',
				],
			],
		],
		'expected' => "\n" . '<link href="https://example.org/a.png" rel="preload">',
	],
];
