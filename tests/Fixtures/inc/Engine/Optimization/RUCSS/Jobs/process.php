<?php

$small_job = [
	'code'     => 200,
	'status'   => 'completed',
	'message'  => 'Treeshaked successfully!',
	'contents' => [
		'shakedCSS'      => 'a{}',
		'shakedCSS_size' => 100,
	],
];

$valid_job = [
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
			'failed'    => 1,
			'completed' => 1,
		],
	],
	'smallCssJobOnly'          => [
		'config'   => [
			'min_size' => 150,
			'jobs'     => [ $small_job ],
		],
		'expected' => [
			'failed'    => 1,
			'completed' => 0,
		],
	],
	'validJobOnly'             => [
		'config'   => [
			'min_size' => 150,
			'jobs'     => [ $valid_job ],
		],
		'expected' => [
			'failed'    => 0,
			'completed' => 1,
		],
	],
];
