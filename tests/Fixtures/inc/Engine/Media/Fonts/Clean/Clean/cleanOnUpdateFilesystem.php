<?php

return [
	'vfs_dir'   => 'wp-content/cache/fonts/',
	'structure' => [
		'wp-content' => [
			'cache' => [
				'fonts' => [
					'1' => [
						'stray-file.txt'  => 'stray',
						'google-fonts'    => [
							'css'   => [
								'ab' => [
									'abcdef.css' => 'body{}',
								],
							],
							'fonts' => [
								'cd' => [
									'cdef01.woff2' => 'font',
									'cdef02.php'   => '<?php // legacy',
									'cdef03.txt'   => 'legacy',
								],
							],
						],
						'background-css'  => [
							'ef' => [
								'ef0123.png' => 'image',
							],
						],
					],
					'2' => [
						'stray-file.txt' => 'sibling',
						'google-fonts'   => [
							'fonts' => [
								'cd' => [
									'cdef01.woff2' => 'font',
								],
							],
						],
					],
				],
			],
		],
	],
	'test_data' => [
		'testShouldEmptyCurrentSiteFontsDirectoryWhenUpdatingFromOlderVersion' => [
			'old_version' => '3.24.3',
			'expected'    => [
				'cleaned' => [
					'vfs://public/wp-content/cache/fonts/1/' => [],
				],
			],
		],
		'testShouldKeepFontsDirectoryWhenUpdatingFromCurrentVersion' => [
			'old_version' => '3.24.5',
			'expected'    => [
				'cleaned' => [],
			],
		],
	],
];
