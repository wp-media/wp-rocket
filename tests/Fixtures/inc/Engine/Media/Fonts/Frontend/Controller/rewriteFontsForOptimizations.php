<?php

return [
	'test_data' => [
		'testShouldReturnOriginalWhenNotAllowed' => [
			'config' => [
				'is_allowed' => false,
				'write'      => false,
			],
			'original' => '<html><body></body></html>',
			'expected' => '<html><body></body></html>',
		],
		'testShouldReturnOriginalWhenNoGoogleFonts' => [
			'config' => [
				'is_allowed' => true,
				'write'      => false,
			],
			'original' => '<html><body></body></html>',
			'expected' => '<html><body></body></html>',
		],
		'testShouldReturnOriginalWhenWriteFailed' => [
			'config' => [
				'is_allowed' => true,
				'write'      => false,
			],
			'original' => file_get_contents( __DIR__ . '/HTML/input_v1.php' ),
			'expected' => file_get_contents( __DIR__ . '/HTML/input_v1.php' ),
		],
		'testShouldRewriteV1Font' => [
			'config' => [
				'is_allowed' => true,
				'write'      => true,
			],
			'original' => file_get_contents( __DIR__ . '/HTML/input_v1.php' ),
			'expected' => file_get_contents( __DIR__ . '/HTML/expected_v1.php' ),
		],
		'testShouldRewriteV2' => [
			'config' => [
				'is_allowed' => true,
				'write'      => true,
			],
			'original' => file_get_contents( __DIR__ . '/HTML/input_v2.php' ),
			'expected' =>  file_get_contents( __DIR__ . '/HTML/expected_v2.php' ),
		],
		'testShouldRewriteV1AndV2' => [
			'config' => [
				'is_allowed' => true,
				'write'      => true,
			],
			'original' => file_get_contents( __DIR__ . '/HTML/input_v1_v2.php' ),
			'expected' => file_get_contents( __DIR__ . '/HTML/expected_v1_v2.php' ),
		],
		'testShouldEscapeDecodedReferenceInParameters' => [
			'config'   => [
				'is_allowed' => true,
				'write'      => true,
			],
			'original' => '<html><head><link href="https://fonts.googleapis.com/css2?family=Roboto&#34;display=swap" rel="stylesheet"></head><body></body></html>',
			'expected' => '<html><head><link rel="stylesheet" href="http://example.org/wp-content/cache/fonts/1/google-fonts/css/e/9/f/680fa5128d984fe6721ee969baea5.css" data-wpr-hosted-gf-parameters="family=Roboto&quot;display=swap"/></head><body></body></html>',
		],
		'testShouldPrintEmptyParametersWhenUrlHasNoQuery' => [
			'config'   => [
				'is_allowed' => true,
				'write'      => true,
			],
			'original' => '<html><head><link href="https://fonts.googleapis.com/css/roboto" rel="stylesheet"></head><body></body></html>',
			'expected' => '<html><head><link rel="stylesheet" href="http://example.org/wp-content/cache/fonts/1/google-fonts/css/6/5/c/7ba703384c069cdfc8cd290ccda3c.css" data-wpr-hosted-gf-parameters=""/></head><body></body></html>',
		],
	],
];
