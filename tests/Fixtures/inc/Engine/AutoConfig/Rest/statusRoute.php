<?php

return [
	'testShouldAnswer404WhenThereIsNoActiveJob'    => [
		'config'   => [ 'path' => '/jobs' ],
		'expected' => [ 'status' => 404, 'code' => 'no_job' ],
	],
	'testShouldAnswer404WhenTheJobDoesNotExist'    => [
		'config'   => [ 'path' => '/jobs/{job}' ],
		'expected' => [ 'status' => 404, 'code' => 'no_job' ],
	],
	'testShouldNotMatchAMalformedJobId'            => [
		'config'   => [ 'path' => '/jobs/not-a-job' ],
		'expected' => [ 'status' => 404, 'code' => 'rest_no_route' ],
	],
];
