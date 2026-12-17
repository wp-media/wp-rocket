<?php

return [
	'testShouldAnswer404WhenThereIsNoActiveJob' => [
		'config'   => [ 'path' => '/jobs/cancel', 'state' => null ],
		'expected' => [ 'status' => 404, 'code' => 'no_job' ],
	],
	'testShouldAnswer404WhenTheJobDoesNotExist' => [
		'config'   => [ 'path' => '/jobs/{job}/cancel', 'state' => null ],
		'expected' => [ 'status' => 404, 'code' => 'no_job' ],
	],
	'testShouldNotMatchAMalformedJobId'         => [
		'config'   => [ 'path' => '/jobs/not-a-job/cancel', 'state' => null ],
		'expected' => [ 'status' => 404, 'code' => 'rest_no_route' ],
	],
	'testShouldAnswer409ForAJobThatIsNotRunning' => [
		'config'   => [ 'path' => '/jobs/{job}/cancel', 'state' => 'final' ],
		'expected' => [ 'status' => 409, 'code' => 'not_running', 'job_id' => 'CONFIG--01HZX0000000000000000000AA' ],
	],
];
