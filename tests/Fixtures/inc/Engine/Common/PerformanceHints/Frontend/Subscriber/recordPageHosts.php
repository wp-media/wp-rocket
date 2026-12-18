<?php

$html = '<html><head><title>Test</title>'
	. '<link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Roboto" type="text/css" media="all">'
	. '</head><body><p>Content</p></body></html>';

$row = [
	'status'  => 'completed',
	'url'     => 'http://example.org',
	'domains' => json_encode( [ 'https://fonts.googleapis.com', 'https://tracker.attacker.example' ] ),
];

$googleapis_hint = '#<link\b[^>]*href="https://fonts\.googleapis\.com"[^>]*rel="(?:dns-prefetch|preconnect)"#';

// Cases a-i of the QA regression review: each page uses its host in one way only, and a forged beacon row stores it
// next to an attacker host.
$page = function ( $head, $body = '' ) {
	return '<html><head><title>Test</title>' . $head . '</head><body><p>Content</p>' . $body . '</body></html>';
};

$row_with = function ( $host ) {
	return [
		'status'  => 'completed',
		'url'     => 'http://example.org',
		'domains' => json_encode( [ 'https://' . $host, 'https://tracker.attacker.example' ] ),
	];
};

$hint = function ( $host ) {
	return '#<link\b[^>]*href="https://' . preg_quote( $host, '#' ) . '"[^>]*rel="(?:dns-prefetch|preconnect)"#';
};

$host_cases = [
	'shouldKeepHintForDataBackgroundAttributeHost'   => [
		'host' => 'h-a.example',
		'html' => $page( '', '<div data-background="https://h-a.example/x.jpg"></div>' ),
	],
	'shouldKeepHintForDataOriginalAttributeHost'     => [
		'host' => 'h-b.example',
		'html' => $page( '', '<img data-original="https://h-b.example/x.jpg">' ),
	],
	'shouldKeepHintForDataImageAttributeHost'        => [
		'host' => 'h-c.example',
		'html' => $page( '', '<div data-image="https://h-c.example/x.jpg"></div>' ),
	],
	'shouldKeepHintForPreloadedStylesheetHost'       => [
		'host'  => 'h-e.example',
		'html'  => $page( '<link rel="preload" as="style" href="http://example.org/wp-content/uploads/direct.css" onload="this.rel=\'stylesheet\'">' ),
		'files' => [
			'wp-content/uploads/direct.css' => '.hero{background:url(https://h-e.example/bg.png)}',
		],
	],
	'shouldKeepHintForImportedStylesheetHost'        => [
		'host'  => 'h-f.example',
		'html'  => $page( '<link rel="stylesheet" href="http://example.org/wp-content/uploads/importer.css">' ),
		'files' => [
			'wp-content/uploads/importer.css' => '@import url("deep.css");',
			'wp-content/uploads/deep.css'     => '.hero{background:url(https://h-f.example/bg.png)}',
		],
	],
	'shouldKeepHintForImgSrcHost'                    => [
		'host' => 'h-h.example',
		'html' => $page( '', '<img src="https://h-h.example/a.jpg">' ),
	],
	'shouldKeepHintForStylesheetHost'                => [
		'host'  => 'h-i.example',
		'html'  => $page( '<link rel="stylesheet" href="http://example.org/wp-content/uploads/direct.css">' ),
		'files' => [
			'wp-content/uploads/direct.css' => '.hero{background:url(https://h-i.example/bg.png)}',
		],
	],
];

$test_data = [];

foreach ( $host_cases as $name => $case ) {
	$test_data[ $name ] = [
		'config'   => [
			'html'  => $case['html'],
			'files' => $case['files'] ?? [],
			'row'   => $row_with( $case['host'] ),
		],
		'expected' => [
			'contains'     => [
				$hint( $case['host'] ),
			],
			'not_contains' => [
				'tracker.attacker.example',
			],
		],
	];
}

// Case d: URLs inside JSON attributes (page builder settings) are not collected yet, pending a decision.
$test_data['shouldDropHintForHostOnlyInJsonAttribute'] = [
	'config'   => [
		'html' => $page( '', '<div data-settings=\'{"background_image":{"url":"https://h-d.example/x.jpg"}}\'></div>' ),
		'row'  => $row_with( 'h-d.example' ),
	],
	'expected' => [
		'contains'     => [],
		'not_contains' => [
			'href="https://h-d.example"',
			'tracker.attacker.example',
		],
	],
];

return [
	'test_data' => $test_data + [
		'shouldKeepGoogleFontsHintWhenGoogleFontsCombineRewritesThePage' => [
			'config'   => [
				'minify_google_fonts' => true,
				'html'                => $html,
				'row'                 => $row,
			],
			'expected' => [
				'contains'     => [
					$googleapis_hint,
				],
				'not_contains' => [
					// Google Fonts combine replaced the original stylesheet tag.
					'css?family=Roboto" type="text/css" media="all"',
					'tracker.attacker.example',
				],
			],
		],
		'shouldKeepGoogleFontsHintWithoutGoogleFontsCombine'              => [
			'config'   => [
				'minify_google_fonts' => false,
				'html'                => $html,
				'row'                 => $row,
			],
			'expected' => [
				'contains'     => [
					$googleapis_hint,
				],
				'not_contains' => [
					'tracker.attacker.example',
				],
			],
		],
	],
];
