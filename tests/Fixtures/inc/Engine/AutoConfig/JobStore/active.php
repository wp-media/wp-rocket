<?php

return [
	'a starting job is active' => [
		'config'   => [ 'starting' => [] ],
		'expected' => 'starting',
	],
	'a running job is active' => [
		'config'   => [ 'job' => [] ],
		'expected' => 'running',
	],
	'a job with a cancel requested is active' => [
		'config'   => [ 'job' => [ 'state' => 'cancel_requested' ] ],
		'expected' => 'cancel_requested',
	],
	'a job with a failed cancel is active' => [
		'config'   => [ 'job' => [ 'state' => 'cancel_failed' ] ],
		'expected' => 'cancel_failed',
	],
	'a final job is not active' => [
		'config'   => [ 'job' => [ 'state' => 'final' ] ],
		'expected' => null,
	],
	'an abandoned job is not active' => [
		'config'   => [ 'job' => [ 'state' => 'abandoned' ] ],
		'expected' => null,
	],
	'testShouldSurviveAnOptionThatIsNotAnArray' => [
		'config'   => [ 'saved' => 'garbage' ],
		'expected' => null,
	],
];
