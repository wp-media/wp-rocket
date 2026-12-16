<?php

$small_job = [
	'url'      => 'http://example.org/small',
	'code'     => 200,
	'status'   => 'completed',
	'message'  => 'Treeshaked successfully!',
	'contents' => [
		'shakedCSS'      => 'a{}',
		'shakedCSS_size' => 100,
	],
];

$valid_job = [
	'url'      => 'http://example.org/valid',
	'code'     => 200,
	'status'   => 'completed',
	'message'  => 'Treeshaked successfully!',
	'contents' => [
		'shakedCSS'      => 'body{color:red}',
		'shakedCSS_size' => 58299,
	],
];

return [
	'validJobAfterSmallCssJob' => [
		'config'   => [
			'min_size' => 150,
			'jobs'     => [ $small_job, $valid_job ],
		],
		'expected' => [
			'failed'    => [ 'http://example.org/small' ],
			'completed' => [ 'http://example.org/valid' ],
		],
	],
	'smallCssJobOnly'          => [
		'config'   => [
			'min_size' => 150,
			'jobs'     => [ $small_job ],
		],
		'expected' => [
			'failed'    => [ 'http://example.org/small' ],
			'completed' => [],
		],
	],
	'validJobOnly'             => [
		'config'   => [
			'min_size' => 150,
			'jobs'     => [ $valid_job ],
		],
		'expected' => [
			'failed'    => [],
			'completed' => [ 'http://example.org/valid' ],
		],
	],
];
