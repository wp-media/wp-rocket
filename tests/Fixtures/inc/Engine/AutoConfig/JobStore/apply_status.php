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
			'stored_keys'         => [ 'id', 'user_id', 'service_url', 'started', 'state', 'service_state', 'step', 'ui_steps', 'error', 'summary', 'settings', 'targets', 'saved', 'plugin_restored', 'ref' ],
			'stored_summary_keys' => [ 'outcome', 'restore_verified', 'restore_full', 'enabled', 'disabled', 'failure_reason' ],
			'saved_excludes'      => [ 'SECRET', 'full result' ],
		],
	],
	'testApplyStatusShouldKeepTheUiStepsSettingsAndServiceState' => [
		'config'   => [
			'job'     => [],
			'updates' => [
				[
					'state' => 'succeeded',
					'more'  => [
						'ui_steps' => [ 1 => 'done', 2 => 'done', 3 => 'done', 4 => 'done' ],
						'settings' => [
							[
								'option' => 'minify_css',
								'status' => 'enabled',
							],
							[
								'option' => 'delay_js',
								'status' => 'disabled',
							],
						],
					],
				],
			],
		],
		'expected' => [
			'results' => [ true ],
			'job'     => [
				'state'         => 'final',
				'service_state' => 'succeeded',
				'ui_steps'      => [ 1 => 'done', 2 => 'done', 3 => 'done', 4 => 'done' ],
				'settings'      => [
					[
						'option' => 'minify_css',
						'status' => 'enabled',
					],
					[
						'option' => 'delay_js',
						'status' => 'disabled',
					],
				],
				'saved'         => false,
			],
		],
	],
	'testApplyStatusShouldKeepTheLastUiStepsWhenTheStatusHasNone' => [
		'config'   => [
			'job'     => [],
			'prime'   => [
				[
					'state' => 'running',
					'more'  => [ 'ui_steps' => [ 1 => 'done', 2 => 'running', 3 => 'pending', 4 => 'pending' ] ],
				],
			],
			'updates' => [ [ 'state' => 'running' ] ],
		],
		'expected' => [
			'results' => [ false ],
			'job'     => [
				'service_state' => 'running',
				'ui_steps'      => [ 1 => 'done', 2 => 'running', 3 => 'pending', 4 => 'pending' ],
			],
		],
	],
	'testApplyStatusShouldWhitelistTamperedUiStepsAndSettings' => [
		'config'   => [
			'job'     => [],
			'updates' => [
				[
					'state' => 'succeeded',
					'more'  => [
						'ui_steps' => [ 1 => 'done', 2 => '<b>hacked</b>', 4 => [ 'done' ], 9 => 'done' ],
						'settings' => array_merge(
							[
								[
									'option' => 'Bad Option',
									'status' => 'enabled',
								],
								[
									'option' => 'minify_css',
									'status' => 'on',
								],
								[
									'option' => 'emoji',
									'status' => 'enabled',
									'secret' => 'SECRET',
								],
							],
							array_map(
								function ( $index ) {
									return [
										'option' => 'option_' . $index,
										'status' => 'enabled',
									];
								},
								range( 1, 150 )
							)
						),
					],
				],
			],
		],
		'expected' => [
			'results'        => [ true ],
			'job'            => [
				'ui_steps'          => [ 1 => 'done', 2 => 'pending', 3 => 'pending', 4 => 'pending' ],
				'settings.0'        => [
					'option' => 'emoji',
					'status' => 'enabled',
				],
				'settings.99.option' => 'option_99',
			],
			'settings_count' => 100,
			'saved_excludes' => [ 'SECRET', 'hacked', 'Bad Option' ],
		],
	],
	'testApplyStatusShouldGiveDefaultsToAJobKeptBeforeTheNewFields' => [
		'config'   => [
			'saved'   => [
				[
					'id'          => $id_1,
					'user_id'     => 7,
					'service_url' => 'https://service.example.com',
					'started'     => 1000,
					'state'       => 'running',
					'step'        => 'check',
					'error'       => '',
					'summary'     => null,
				],
			],
			'updates' => [ [ 'state' => 'running' ] ],
		],
		'expected' => [
			'results' => [ false ],
			'job'     => [
				'service_state' => 'running',
				'ui_steps'      => [ 1 => 'pending', 2 => 'pending', 3 => 'pending', 4 => 'pending' ],
				'settings'      => [],
				'saved'         => false,
			],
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
