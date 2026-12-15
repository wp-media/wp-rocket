<?php

$id_1 = 'CONFIG--01HZX0000000000000000000AA';
$id_2 = 'CONFIG--01HZX0000000000000000000BB';

return [
	'testShouldStoreOnlyTheWhitelistedFieldsAndTheShortSummary' => [
		'config'   => [
			'job'     => [],
			'updates' => [
				[
					'state' => 'failed',
					'more'  => [
						'applicationPassword' => 'SECRET-PASSWORD',
						'licenseKey'          => 'SECRET-KEY',
						'result'              => [ 'big' => 'full result' ],
						'summary'             => [
							'outcome'             => 'failed',
							'restore_verified'    => true,
							'enabled'             => 2,
							'disabled'            => 1,
							'failure_reason'      => 'finalize_failed',
							'full_result'         => 'long text',
							'applicationPassword' => 'SECRET-PASSWORD',
						],
					],
				],
			],
		],
		'expected' => [
			'results'             => [ true ],
			'stored_keys'         => [ 'id', 'user_id', 'service_url', 'started', 'state', 'step', 'error', 'summary', 'targets' ],
			'stored_summary_keys' => [ 'outcome', 'restore_verified', 'enabled', 'disabled', 'failure_reason' ],
			'saved_excludes'      => [ 'SECRET', 'full result' ],
		],
	],
	'testApplyStatusShouldReportOnlyTheMoveToFinal: queued' => [
		'config'   => [
			'job'     => [],
			'updates' => [ [ 'state' => 'queued' ] ],
		],
		'expected' => [ 'results' => [ false ] ],
	],
	'testApplyStatusShouldReportOnlyTheMoveToFinal: running with a new step' => [
		'config'   => [
			'job'     => [],
			'updates' => [
				[
					'state' => 'running',
					'more'  => [ 'step' => 'apply' ],
				],
			],
		],
		'expected' => [
			'results' => [ false ],
			'job'     => [ 'step' => 'apply' ],
		],
	],
	'testApplyStatusShouldReportOnlyTheMoveToFinal: succeeded' => [
		'config'   => [
			'job'     => [],
			'updates' => [ [ 'state' => 'succeeded' ] ],
		],
		'expected' => [
			'results' => [ true ],
			'job'     => [ 'state' => 'final' ],
		],
	],
	'testApplyStatusShouldReportOnlyTheMoveToFinal: failed' => [
		'config'   => [
			'job'     => [],
			'updates' => [ [ 'state' => 'failed' ] ],
		],
		'expected' => [
			'results' => [ true ],
			'job'     => [ 'state' => 'final' ],
		],
	],
	'testApplyStatusShouldReportOnlyTheMoveToFinal: cancelled' => [
		'config'   => [
			'job'     => [],
			'updates' => [ [ 'state' => 'cancelled' ] ],
		],
		'expected' => [
			'results' => [ true ],
			'job'     => [ 'state' => 'final' ],
		],
	],
	'testRefreshingAFinalOrAbandonedJobShouldNeverChangeItsStateNorReportAMove: final' => [
		'config'   => [
			'job'     => [ 'state' => 'final' ],
			'updates' => [
				[
					'state' => 'failed',
					'more'  => [ 'summary' => [ 'outcome' => 'x' ] ],
				],
				[ 'state' => 'running' ],
			],
		],
		'expected' => [
			'results' => [ false, false ],
			'job'     => [
				'state'           => 'final',
				'summary.outcome' => 'x',
			],
		],
	],
	'testRefreshingAFinalOrAbandonedJobShouldNeverChangeItsStateNorReportAMove: abandoned' => [
		'config'   => [
			'job'     => [ 'state' => 'abandoned' ],
			'updates' => [
				[
					'state' => 'failed',
					'more'  => [ 'summary' => [ 'outcome' => 'x' ] ],
				],
				[ 'state' => 'running' ],
			],
		],
		'expected' => [
			'results' => [ false, false ],
			'job'     => [
				'state'           => 'abandoned',
				'summary.outcome' => 'x',
			],
		],
	],
	'testApplyStatusShouldNotWriteWhenNothingChanged' => [
		'config'   => [
			'job'     => [],
			'prime'   => [ [ 'state' => 'running' ] ],
			'updates' => [ [ 'state' => 'running' ] ],
		],
		'expected' => [
			'results' => [ false ],
			'writes'  => 0,
		],
	],
	'testApplyStatusShouldIgnoreUnknownStatesAndJobs: unknown state' => [
		'config'   => [
			'job'     => [],
			'updates' => [ [ 'state' => 'weird' ] ],
		],
		'expected' => [
			'results' => [ false ],
			'job'     => [ 'state' => 'running' ],
			'writes'  => 0,
		],
	],
	'testApplyStatusShouldIgnoreUnknownStatesAndJobs: empty status' => [
		'config'   => [
			'job'     => [],
			'updates' => [ [ 'parsed' => [] ] ],
		],
		'expected' => [
			'results' => [ false ],
			'job'     => [ 'state' => 'running' ],
			'writes'  => 0,
		],
	],
	'testApplyStatusShouldIgnoreUnknownStatesAndJobs: unknown job' => [
		'config'   => [
			'job'     => [],
			'updates' => [
				[
					'job_id' => $id_2,
					'state'  => 'succeeded',
				],
			],
		],
		'expected' => [
			'results' => [ false ],
			'job'     => [ 'state' => 'running' ],
			'writes'  => 0,
		],
	],
	'testApplyStatusShouldFollowTheServiceCancelFlag' => [
		'config'   => [
			'job'     => [],
			'updates' => [
				[
					'state' => 'running',
					'more'  => [ 'cancel_requested' => true ],
				],
			],
		],
		'expected' => [
			'results' => [ false ],
			'job'     => [ 'state' => 'cancel_requested' ],
		],
	],
	'testApplyStatusShouldKeepALocalCancelState: cancel_requested stays when the flag clears' => [
		'config'   => [
			'job'     => [],
			'prime'   => [
				[
					'state' => 'running',
					'more'  => [ 'cancel_requested' => true ],
				],
			],
			'updates' => [ [ 'state' => 'running' ] ],
		],
		'expected' => [
			'results' => [ false ],
			'job'     => [ 'state' => 'cancel_requested' ],
		],
	],
	'testApplyStatusShouldKeepALocalCancelState: cancel_failed stays' => [
		'config'   => [
			'job'     => [ 'state' => 'cancel_failed' ],
			'updates' => [ [ 'state' => 'running' ] ],
		],
		'expected' => [
			'results' => [ false ],
			'job'     => [ 'state' => 'cancel_failed' ],
		],
	],
];
