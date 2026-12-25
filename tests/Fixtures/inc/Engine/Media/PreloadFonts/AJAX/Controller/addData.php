<?php

return [
	'testShouldAddItemToDB' => [
		'config'   => [
			'filter'    => true,
			'url'       => 'http://example.org',
			'is_mobile' => false,
			'results' => json_encode([
				'preload_fonts' => [
					'https://fonts.gstatic.com/s/raleway/v34/1Ptug8zYS_SKggPNyC0IT4ttDfA.woff2',
					'https://fonts.googleapis.com/css?family=Roboto',
				]
			]),
		],
		'expected' => [
			'item'    => [
				'url'            => 'http://example.org',
				'is_mobile'      => false,
				'status'         => 'completed',
				'fonts' => json_encode(
					[
						'https://fonts.gstatic.com/s/raleway/v34/1Ptug8zYS_SKggPNyC0IT4ttDfA.woff2',
					],
				),
				'last_accessed'  => '2025-02-02 00:00:00',
				'created_at'     => '2025-02-02 00:00:00',
				'error_message'  => ''
			],
			'result'  => true,
			'message' => [
				'url'            => 'http://example.org',
				'is_mobile'      => false,
				'status'         => 'completed',
				'error_message'  => '',
				'fonts' => json_encode(
					[
						'https://fonts.gstatic.com/s/raleway/v34/1Ptug8zYS_SKggPNyC0IT4ttDfA.woff2',
					],
				),
				'created_at'     => '2025-02-02 00:00:00',
				'last_accessed'  => '2025-02-02 00:00:00',
			],
		],
	],
	'testShouldDropNonFontUrlsWhenNoExclusions' => [
		'config'   => [
			'filter'     => true,
			'url'        => 'http://example.org',
			'is_mobile'  => false,
			'exclusions' => [],
			'results'    => json_encode([
				'preload_fonts' => [
					'https://example.org/wp-content/themes/theme/font.woff2',
					'https://attacker.example/tracker.php',
					'https://attacker.example/pixel.gif',
					'https://attacker.example/no-extension',
					'https://attacker.example/endpoint?x=.woff2',
					'https://attacker.example/endpoint#.woff2',
					'https://example.org/wp-content/themes/theme/font2.WOFF2',
					'https://example.org/wp-content/themes/theme/font3.woff2?ver=1.0',
				]
			]),
		],
		'expected' => [
			'item'    => [
				'url'            => 'http://example.org',
				'is_mobile'      => false,
				'status'         => 'completed',
				'fonts' => json_encode(
					[
						'https://example.org/wp-content/themes/theme/font.woff2',
						'https://example.org/wp-content/themes/theme/font2.WOFF2',
						'https://example.org/wp-content/themes/theme/font3.woff2?ver=1.0',
					],
				),
				'last_accessed'  => '2025-02-02 00:00:00',
				'created_at'     => '2025-02-02 00:00:00',
				'error_message'  => ''
			],
			'result'  => true,
			'message' => [
				'url'            => 'http://example.org',
				'is_mobile'      => false,
				'status'         => 'completed',
				'error_message'  => '',
				'fonts' => json_encode(
					[
						'https://example.org/wp-content/themes/theme/font.woff2',
						'https://example.org/wp-content/themes/theme/font2.WOFF2',
						'https://example.org/wp-content/themes/theme/font3.woff2?ver=1.0',
					],
				),
				'created_at'     => '2025-02-02 00:00:00',
				'last_accessed'  => '2025-02-02 00:00:00',
			],
		],
	],
	'testShouldOnlyAddMaxNumberOfFonts' => [
		'config'   => [
			'filter'     => true,
			'url'        => 'http://example.org',
			'is_mobile'  => false,
			'max_number' => 1,
			'results'    => json_encode( [
				'preload_fonts' => [
					'https://fonts.gstatic.com/s/raleway/v34/1Ptug8zYS_SKggPNyC0IT4ttDfA.woff2',
					'https://fonts.googleapis.com/css?family=Roboto',
				],
			] ),
		],
		'expected' => [
			'item'    => [
				'url'           => 'http://example.org',
				'is_mobile'     => false,
				'status'        => 'completed',
				'fonts'         => json_encode( [ 'https://fonts.gstatic.com/s/raleway/v34/1Ptug8zYS_SKggPNyC0IT4ttDfA.woff2' ] ),
				'last_accessed' => '2025-02-02 00:00:00',
				'created_at'    => '2025-02-02 00:00:00',
				'error_message' => '',
			],
			'result'  => true,
			'message' => [
				'url'           => 'http://example.org',
				'is_mobile'     => false,
				'status'        => 'completed',
				'error_message' => '',
				'fonts'         => json_encode( [ 'https://fonts.gstatic.com/s/raleway/v34/1Ptug8zYS_SKggPNyC0IT4ttDfA.woff2' ] ),
				'created_at'    => '2025-02-02 00:00:00',
				'last_accessed' => '2025-02-02 00:00:00',
			],
		],
	],
	'testShouldOnlyAddItemsNotExcluded' => [
		'config'   => [
			'filter'    => true,
			'url'       => 'http://example.org',
			'is_mobile' => false,
			'results' => json_encode([
				'preload_fonts' => [
					'https://fonts.gstatic.com/s/raleway/v34/1Ptug8zYS_SKggPNyC0IT4ttDfA.woff2',
					'https://fonts.googleapis.com/css?family=Roboto',
					'https://fonts.gstatic.com/s/montserrat/v25/JTUQjIg1_i6t8kCHKm459WxZ.woff2',
					'https://fonts.gstatic.com/s/lato/v24/S6uyw4BMUTPHjx4wWw.woff2',
					'File Not Found',
				]
			]),
			'exclusions' => [
				'Montserrat',
				'https://fonts.gstatic.com/s/lato/v24/S6uyw4BMUTPHjx4wWw.woff2',
			]
		],
		'expected' => [
			'item'    => [
				'url'            => 'http://example.org',
				'is_mobile'      => false,
				'status'         => 'completed',
				'fonts' => json_encode(
					[
						'https://fonts.gstatic.com/s/raleway/v34/1Ptug8zYS_SKggPNyC0IT4ttDfA.woff2',
					],
				),
				'last_accessed'  => '2025-02-02 00:00:00',
				'created_at'     => '2025-02-02 00:00:00',
				'error_message'  => ''
			],
			'result'  => true,
			'message' => [
				'url'            => 'http://example.org',
				'is_mobile'      => false,
				'status'         => 'completed',
				'error_message'  => '',
				'fonts' => json_encode(
					[
						'https://fonts.gstatic.com/s/raleway/v34/1Ptug8zYS_SKggPNyC0IT4ttDfA.woff2',
					],
				),
				'created_at'     => '2025-02-02 00:00:00',
				'last_accessed'  => '2025-02-02 00:00:00',
			],
		],
	],
	'testShouldBailWhenNotAllowed' => [
		'config'   => [
			'filter'    => false,
			'url'       => 'http://example.org',
			'is_mobile' => false,
			'results' => json_encode(
				[
					'preload_fonts' => []
				],
			),
		],
		'expected' => [
			'item'    => [
				'url'           => 'http://example.org',
				'is_mobile'     => false,
				'status'        => 'completed',
				'fonts'         => [],
				'created_at'    => '2025-02-02 00:00:00',
				'last_accessed' => '2025-02-02 00:00:00',
			],
			'result'  => false,
			'message' => 'not allowed',
		],
	],
	'testShouldBailoutWhenDBError' => [
		'config'   => [
			'filter'    => true,
			'url'       => 'http://example.org',
			'is_mobile' => false,
			'results' => json_encode([
				'preload_fonts' => [
					'https://fonts.gstatic.com/s/raleway/v34/1Ptug8zYS_SKggPNyC0IT4ttDfA.woff2',
					'https://fonts.googleapis.com/css?family=Roboto',
				]
			]),
		],
		'expected' => [
			'item'    => [
				'url'            => 'http://example.org',
				'is_mobile'      => false,
				'status'         => 'completed',
				'fonts' => json_encode(
					[
						'https://fonts.gstatic.com/s/raleway/v34/1Ptug8zYS_SKggPNyC0IT4ttDfA.woff2',
					],
				),
				'last_accessed'  => '2025-02-02 00:00:00',
				'created_at'     => '2025-02-02 00:00:00',
				'error_message'  => ''
			],
			'result'  => false,
			'message' => 'error when adding the entry to the database',
		],
	],
	'testShouldAddItemToDBWhenMobile' => [
		'config'   => [
			'filter'    => true,
			'url'       => 'http://example.org',
			'is_mobile' => true,
			'results' => json_encode([
				'preload_fonts' => [
					'https://fonts.gstatic.com/s/raleway/v34/1Ptug8zYS_SKggPNyC0IT4ttDfA.woff2',
					'https://fonts.googleapis.com/css?family=Roboto',
				]
			]),
		],
		'expected' => [
			'item'    => [
				'url'            => 'http://example.org',
				'is_mobile'      => true,
				'status'         => 'completed',
				'fonts' => json_encode(
					[
						'https://fonts.gstatic.com/s/raleway/v34/1Ptug8zYS_SKggPNyC0IT4ttDfA.woff2',
					],
				),
				'last_accessed'  => '2025-02-02 00:00:00',
				'created_at'     => '2025-02-02 00:00:00',
				'error_message'  => ''
			],
			'result'  => true,
			'message' => [
				'url'            => 'http://example.org',
				'is_mobile'      => true,
				'status'         => 'completed',
				'error_message'  => '',
				'fonts' => json_encode(
					[
						'https://fonts.gstatic.com/s/raleway/v34/1Ptug8zYS_SKggPNyC0IT4ttDfA.woff2',
					],
				),
				'created_at'     => '2025-02-02 00:00:00',
				'last_accessed'  => '2025-02-02 00:00:00',
			],
		],
	],
	'testShouldNotAddItemToDBWhenNoData' => [
		'config'   => [
			'filter'    => true,
			'url'       => 'http://example.org',
			'is_mobile' => false,
			'results' => json_encode(
				[
					'preload_fonts' => []
				],
			),
		],
		'expected' => [
			'item'    => [
				'url'           => 'http://example.org',
				'is_mobile'     => false,
				'status'        => 'completed',
				'fonts'         => '[]',
				'last_accessed' => '2025-01-01 00:00:00',
				'error_message' => '',
				'created_at'    => '2025-01-01 00:00:00',
			],
			'result'  => true,
			'message' => [
				'url'           => 'http://example.org',
				'is_mobile'     => false,
				'status'        => 'completed',
				'error_message' => '',
				'fonts'         => '[]',
				'created_at'    => '2025-01-01 00:00:00',
				'last_accessed' => '2025-01-01 00:00:00',
			],
		],
	],
	'testShouldRejectFontsOnStylesheetHostWhateverTheCase' => [
		'config'   => [
			'filter'    => true,
			'url'       => 'http://example.org',
			'is_mobile' => false,
			'results'   => json_encode( [
				'preload_fonts' => [
					'https://FONTS.GOOGLEAPIS.COM/s/x.woff2',
					'//fonts.googleapis.com/s/x.woff2',
					'https://fonts.googleapis.com./s/x.woff2',
					'https://fonts.gstatic.com/s/roboto/v30/x.woff2',
				],
			] ),
		],
		'expected' => [
			'item'    => [
				'url'           => 'http://example.org',
				'is_mobile'     => false,
				'status'        => 'completed',
				'fonts'         => json_encode(
					[
						'https://fonts.gstatic.com/s/roboto/v30/x.woff2',
					]
				),
				'last_accessed' => '2025-01-01 00:00:00',
				'error_message' => '',
				'created_at'    => '2025-01-01 00:00:00',
			],
			'result'  => true,
			'message' => [
				'url'           => 'http://example.org',
				'is_mobile'     => false,
				'status'        => 'completed',
				'error_message' => '',
				'fonts'         => json_encode(
					[
						'https://fonts.gstatic.com/s/roboto/v30/x.woff2',
					]
				),
				'created_at'    => '2025-01-01 00:00:00',
				'last_accessed' => '2025-01-01 00:00:00',
			],
		],
	],
	'testShouldRejectFontsWithUnsafeShapes' => [
		'config'   => [
			'filter'    => true,
			'url'       => 'http://example.org',
			'is_mobile' => false,
			'results'   => json_encode( [
				'preload_fonts' => [
					'https://example.org/fonts/a&#34;b.woff2',
					'https://example.org/fonts/a&quot;b.woff2',
					'https://user@example.org/fonts/a.woff2',
					'javascript://example.org/fonts/a.woff2',
					'https://example.org/fonts/a\\b.woff2',
					'https://example.org/fonts/a`b.woff2',
					'https://example.org/' . str_repeat( 'a', 2048 ) . '.woff2',
					'/wp-content/fonts/a.woff2',
				],
			] ),
		],
		'expected' => [
			'item'    => [
				'url'           => 'http://example.org',
				'is_mobile'     => false,
				'status'        => 'completed',
				'fonts'         => json_encode(
					[
						'/wp-content/fonts/a.woff2',
					]
				),
				'last_accessed' => '2025-01-01 00:00:00',
				'error_message' => '',
				'created_at'    => '2025-01-01 00:00:00',
			],
			'result'  => true,
			'message' => [
				'url'           => 'http://example.org',
				'is_mobile'     => false,
				'status'        => 'completed',
				'error_message' => '',
				'fonts'         => json_encode(
					[
						'/wp-content/fonts/a.woff2',
					]
				),
				'created_at'    => '2025-01-01 00:00:00',
				'last_accessed' => '2025-01-01 00:00:00',
			],
		],
	],
	'testShouldRejectFontsChangedBySanitizer' => [
		'config'   => [
			'filter'    => true,
			'url'       => 'http://example.org',
			'is_mobile' => false,
			'results'   => json_encode( [
				'preload_fonts' => [
					'https://example.org/fonts/a.woff2?x=1&y=2',
					'https://example.org/fonts/b.woff2',
				],
			] ),
		],
		'expected' => [
			'item'    => [
				'url'           => 'http://example.org',
				'is_mobile'     => false,
				'status'        => 'completed',
				'fonts'         => json_encode(
					[
						'https://example.org/fonts/b.woff2',
					]
				),
				'last_accessed' => '2025-01-01 00:00:00',
				'error_message' => '',
				'created_at'    => '2025-01-01 00:00:00',
			],
			'result'  => true,
			'message' => [
				'url'           => 'http://example.org',
				'is_mobile'     => false,
				'status'        => 'completed',
				'error_message' => '',
				'fonts'         => json_encode(
					[
						'https://example.org/fonts/b.woff2',
					]
				),
				'created_at'    => '2025-01-01 00:00:00',
				'last_accessed' => '2025-01-01 00:00:00',
			],
		],
	],
	'testShouldKeepRelativeFontWithoutLeadingSlash' => [
		'config'   => [
			'filter'    => true,
			'url'       => 'http://example.org',
			'is_mobile' => false,
			'results'   => json_encode( [
				'preload_fonts' => [
					'wp-content/fonts/a.woff2',
					'fonts/user@2x.woff2',
				],
			] ),
		],
		'expected' => [
			'item'    => [
				'url'           => 'http://example.org',
				'is_mobile'     => false,
				'status'        => 'completed',
				'fonts'         => json_encode(
					[
						'wp-content/fonts/a.woff2',
						'fonts/user@2x.woff2',
					]
				),
				'last_accessed' => '2025-01-01 00:00:00',
				'error_message' => '',
				'created_at'    => '2025-01-01 00:00:00',
			],
			'result'  => true,
			'message' => [
				'url'           => 'http://example.org',
				'is_mobile'     => false,
				'status'        => 'completed',
				'error_message' => '',
				'fonts'         => json_encode(
					[
						'wp-content/fonts/a.woff2',
						'fonts/user@2x.woff2',
					]
				),
				'created_at'    => '2025-01-01 00:00:00',
				'last_accessed' => '2025-01-01 00:00:00',
			],
		],
	],
	'testShouldStopCheckingEntriesOnceMaxNumberIsReached' => [
		'config'   => [
			'filter'     => true,
			'url'        => 'http://example.org',
			'is_mobile'  => false,
			'max_number' => 2,
			'results'    => json_encode( [
				'preload_fonts' => [
					'https://example.org/f1.woff2',
					'https://attacker.example/tracker.php',
					'https://example.org/f2.woff2',
					'https://example.org/f3.woff2',
					'https://example.org/f4.woff2',
				],
			] ),
		],
		'expected' => [
			'checked' => 3,
			'item'    => [
				'url'           => 'http://example.org',
				'is_mobile'     => false,
				'status'        => 'completed',
				'fonts'         => json_encode( [ 'https://example.org/f1.woff2', 'https://example.org/f2.woff2' ] ),
				'last_accessed' => '2025-02-02 00:00:00',
				'created_at'    => '2025-02-02 00:00:00',
				'error_message' => '',
			],
			'result'  => true,
			'message' => [
				'url'           => 'http://example.org',
				'is_mobile'     => false,
				'status'        => 'completed',
				'error_message' => '',
				'fonts'         => json_encode( [ 'https://example.org/f1.woff2', 'https://example.org/f2.woff2' ] ),
				'created_at'    => '2025-02-02 00:00:00',
				'last_accessed' => '2025-02-02 00:00:00',
			],
		],
	],
];
