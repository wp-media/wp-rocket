<?php

$third_party = 'vfs://public/wp-content/cache/min/3rd-party/';

$structure = require WP_ROCKET_TESTS_FIXTURES_DIR . '/vfs-structure/default.php';

$structure['wp-content']['cache']['min']['3rd-party']['cdn.example.net-loader.php'] = '';
$structure['wp-content']['cache']['min']['3rd-party']['cdn.example.net-file.php']   = [
	'script.js' => '',
];

$deleted = [
	$third_party . '2n7x3vd41f1515951de523cecb81f85e.css',
	$third_party . '2n7x3vd41f1515951de523cecb81f85e.css.gz',
	$third_party . 'bt937b0e3a1884eec34a989485f863ff.js',
	$third_party . 'bt937b0e3a1884eec34a989485f863ff.js.gz',
	$third_party . 'cdn.example.net-loader.php',
	$third_party . 'cdn.example.net-file.php',
];

return [
	'vfs_dir'   => 'wp-content/cache/min/',
	'structure' => $structure,

	'test_data' => [
		'shouldDeleteEntriesWhateverTheirName'           => [
			'config'   => [
				'remove' => [],
			],
			'expected' => [
				'deleted' => $deleted,
				'kept'    => [
					$third_party,
					'vfs://public/wp-content/cache/min/1/5c795b0e3a1884eec34a989485f863ff.js',
					'vfs://public/wp-content/cache/min/2/34a989485f863ff5c795b0e3a1884eec.js',
				],
			],
		],
		'shouldDeleteEntriesWhenBlogMinifyFolderIsAbsent' => [
			'config'   => [
				'remove' => [
					'vfs://public/wp-content/cache/min/1/',
				],
			],
			'expected' => [
				'deleted' => $deleted,
				'kept'    => [
					$third_party,
					'vfs://public/wp-content/cache/min/2/34a989485f863ff5c795b0e3a1884eec.js',
				],
			],
		],
		'shouldDoNothingWhenFolderIsAbsent'              => [
			'config'   => [
				'remove' => [
					$third_party,
				],
			],
			'expected' => [
				'deleted' => [ $third_party ],
				'kept'    => [
					'vfs://public/wp-content/cache/min/1/5c795b0e3a1884eec34a989485f863ff.js',
				],
			],
		],
	],
];
