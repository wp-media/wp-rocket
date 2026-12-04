<?php

return [
	'testShouldKeepTheLastFiftyJobsWithoutAutoload' => [
		'config'   => [ 'saves' => 55 ],
		'expected' => [
			'count'    => 50,
			'user_ids' => [
				0  => 6,
				49 => 55,
			],
			'autoload' => false,
		],
	],
];
