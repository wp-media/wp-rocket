<?php

// Shared by the unit test ('calls' of Actions) and the integration test (the stored job, its copy and its 'state').
return [
	'testDeactivationShouldAbandonTheActiveJobWithoutRestoring' => [
		'config'   => [
			'state' => 'running',
			'copy'  => [ 'lazyload' => 0 ],
		],
		'expected' => [
			'calls' => [
				'deactivate'          => 1,
				'maybe_abandon_stale' => 0,
			],
			'state' => 'abandoned',
		],
	],
	'testDeactivationShouldLeaveAnEndedJobAsItIs'               => [
		'config'   => [
			'state' => 'final',
			'copy'  => [ 'lazyload' => 0 ],
		],
		'expected' => [
			'calls' => [
				'deactivate'          => 1,
				'maybe_abandon_stale' => 0,
			],
			'state' => 'final',
		],
	],
];
