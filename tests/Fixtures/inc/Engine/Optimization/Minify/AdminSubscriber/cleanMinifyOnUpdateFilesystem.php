<?php

return [
	'vfs_dir'   => 'wp-content/cache/min/',
	'structure' => [
		'wp-content' => [
			'cache' => [
				'min' => [
					'1'         => [
						'5c795b0e3a1884eec34a989485f863ff.js'    => 'js',
						'5c795b0e3a1884eec34a989485f863ff.js.gz' => 'js',
						'fa2965d41f1515951de523cecb81f85e.css'   => 'css',
						'fa2965d41f1515951de523cecb81f85e.css.gz' => 'css',
						'wp-includes'                            => [
							'css' => [
								'dashicons-c2ba5f948753896932695bf9dad93d5e.css' => 'css',
							],
							'js'  => [
								'admin-bar-65d8267e813dff6d0059914a4bc252aa.js' => 'js',
							],
						],
					],
					'2'         => [
						'0a1b2c3d4e5f60718293a4b5c6d7e8f9.js'  => 'js',
						'0a1b2c3d4e5f60718293a4b5c6d7e8f9.css' => 'css',
					],
					'3rd-party' => [
						'bt937b0e3a1884eec34a989485f863ff.js'     => 'js',
						'bt937b0e3a1884eec34a989485f863ff.js.gz'  => 'js',
						'bt937b0e3a1884eec34a989485f863ff.css'    => 'css',
					],
				],
			],
		],
	],
	'test_data' => [
		'testShouldCleanCurrentSiteMinifyFilesWhenUpdatingFromOlderVersion' => [
			'old_version' => '3.24.3',
			'expected'    => [
				'cleaned' => [
					'vfs://public/wp-content/cache/min/1/5c795b0e3a1884eec34a989485f863ff.js'     => null,
					'vfs://public/wp-content/cache/min/1/5c795b0e3a1884eec34a989485f863ff.js.gz'  => null,
					'vfs://public/wp-content/cache/min/1/fa2965d41f1515951de523cecb81f85e.css'    => null,
					'vfs://public/wp-content/cache/min/1/fa2965d41f1515951de523cecb81f85e.css.gz' => null,
					'vfs://public/wp-content/cache/min/1/wp-includes/css/dashicons-c2ba5f948753896932695bf9dad93d5e.css' => null,
					'vfs://public/wp-content/cache/min/1/wp-includes/js/admin-bar-65d8267e813dff6d0059914a4bc252aa.js'   => null,
					'vfs://public/wp-content/cache/min/1/wp-includes/css/' => null,
					'vfs://public/wp-content/cache/min/1/wp-includes/js/'  => null,
					'vfs://public/wp-content/cache/min/1/wp-includes/'     => [],
					'vfs://public/wp-content/cache/min/3rd-party/' => [],
				],
			],
		],
		'testShouldKeepMinifyFilesWhenUpdatingFromCurrentVersion' => [
			'old_version' => '3.24.5',
			'expected'    => [
				'cleaned' => [],
			],
		],
	],
];
