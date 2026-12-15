<?php

return [
	'testUnavailableShouldListWhatIsMissing' => [
		'config'   => [
			'available' => false,
			'missing'   => [ 'The constant is not defined.' ],
		],
		'expected' => [
			'available'   => false,
			'unavailable' => [ 'The constant is not defined.' ],
		],
	],
	'testUnavailableShouldGiveTheReasonWhenNothingIsMissing' => [
		'config'   => [
			'available' => false,
			'missing'   => [],
			'reason'    => 'Needs HTTPS.',
		],
		'expected' => [ 'unavailable' => [ 'Needs HTTPS.' ] ],
	],
	'testAvailableShouldGiveThePrefillConsentAndJobs' => [
		'config'   => [
			'available'       => true,
			'consent'         => true,
			'recommendations' => [
				'status'          => 'completed',
				'recommendations' => [
					[
						'option_slug' => 'minify_css',
						'title'       => 'Minify CSS files',
					],
					[ 'option_slug' => 'lazyload' ],
				],
			],
			'jobs'            => [
				[
					'id'      => 'CONFIG--01HZX0000000000000000000BB',
					'started' => 1800,
					'state'   => 'FINAL',
					'step'    => 'done',
					'summary' => null,
				],
				[
					'id'      => 'CONFIG--01HZX0000000000000000000AA',
					'started' => 3600,
					'state'   => 'RUNNING',
					'step'    => 'measuring',
					'summary' => null,
				],
			],
		],
		'expected' => [
			'available'    => true,
			'unavailable'  => [],
			'consent'      => true,
			'options'      => [ 'minify_css', 'lazyload' ],
			'labels'       => [ 'minify_css' => 'Minify CSS files' ],
			'durations'    => [
				1 => 'About 5 minutes',
				2 => 'About 10 minutes',
				3 => 'About 10 minutes',
			],
			'job_ids'      => [ 'CONFIG--01HZX0000000000000000000AA', 'CONFIG--01HZX0000000000000000000BB' ],
			'state_label'  => 'Running',
		],
	],
	'testShouldSayWhenStartIsAvailableAgainAfterATimedOutStart' => [
		'config'   => [
			'available' => true,
			'active'    => [ 'id' => '', 'started' => 3600 ],
		],
		'expected' => [ 'pending_start_contains' => 'Start is available again at 02:00' ],
	],
	'testShouldNotAnnounceATimedOutStartForAJobWithAServiceId' => [
		'config'   => [
			'available' => true,
			'active'    => [ 'id' => 'CONFIG--01HZX0000000000000000000AA', 'started' => 3600 ],
		],
		'expected' => [ 'pending_start' => '' ],
	],
	'testShouldShowNoJobWhenThereIsNone' => [
		'config'   => [ 'available' => true ],
		'expected' => [ 'active_job' => null ],
	],
	'testShouldShowTheRunningJob' => [
		'config'   => [
			'available' => true,
			'active'    => [
				'id'            => 'CONFIG--01HZX0000000000000000000AA',
				'started'       => 3600,
				'state'         => 'running',
				'service_state' => 'running',
				'error'         => '',
				'ui_steps'      => [ 1 => 'done', 2 => 'running', 3 => 'pending', 4 => 'pending' ],
				'settings'      => [],
				'saved'         => false,
				'summary'       => null,
			],
		],
		'expected' => [
			'active_job' => [
				'id'             => 'CONFIG--01HZX0000000000000000000AA',
				'screen_state'   => 'running',
				'screen_message' => 'The test is running.',
				'ui_steps'       => [ 1 => 'done', 2 => 'running', 3 => 'pending', 4 => 'pending' ],
				'settings'       => [],
			],
		],
	],
	'testShouldNotShowAStartWithoutServiceJobId' => [
		'config'   => [
			'available' => true,
			'active'    => [ 'id' => '', 'started' => 3600, 'state' => 'starting' ],
		],
		'expected' => [ 'active_job' => null ],
	],
	'testShouldShowTheLastJobWhenItEndedAndWasNotSaved' => [
		'config'   => [
			'available' => true,
			'jobs'      => [
				[
					'id'            => 'CONFIG--01HZX0000000000000000000AA',
					'started'       => 1800,
					'state'         => 'FINAL',
					'service_state' => 'succeeded',
					'error'         => '',
					'ui_steps'      => [ 1 => 'done', 2 => 'done', 3 => 'skipped', 4 => 'done' ],
					'settings'      => [ [ 'option' => 'minify_css', 'status' => 'enabled' ] ],
					'saved'         => false,
					'summary'       => null,
				],
			],
		],
		'expected' => [
			'active_job' => [
				'id'             => 'CONFIG--01HZX0000000000000000000AA',
				'screen_state'   => 'finished',
				'screen_message' => 'The test is finished.',
				'ui_steps'       => [ 1 => 'done', 2 => 'done', 3 => 'skipped', 4 => 'done' ],
				'settings'       => [ [ 'option' => 'minify_css', 'status' => 'enabled' ] ],
			],
		],
	],
	'testShouldNotShowTheLastJobOnceSaved' => [
		'config'   => [
			'available' => true,
			'jobs'      => [
				[
					'id'            => 'CONFIG--01HZX0000000000000000000AA',
					'started'       => 1800,
					'state'         => 'FINAL',
					'service_state' => 'succeeded',
					'saved'         => true,
					'summary'       => null,
				],
			],
		],
		'expected' => [ 'active_job' => null ],
	],
	'testShouldShowAnAbandonedLastJobAsFailed' => [
		'config'   => [
			'available' => true,
			'jobs'      => [
				[
					'id'      => 'CONFIG--01HZX0000000000000000000AA',
					'started' => 1800,
					'state'   => 'ABANDONED',
					'error'   => '',
					'saved'   => false,
					'summary' => null,
				],
			],
		],
		'expected' => [
			'active_job' => [
				'id'             => 'CONFIG--01HZX0000000000000000000AA',
				'screen_state'   => 'failed',
				'screen_message' => 'The test could not be completed.',
				'ui_steps'       => [],
				'settings'       => [],
			],
		],
	],
];
