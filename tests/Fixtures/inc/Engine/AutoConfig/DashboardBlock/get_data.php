<?php

return [
	'testUnavailableShouldGiveTheReason' => [
		'config'   => [
			'available' => false,
			'reason'    => 'Needs HTTPS.',
		],
		'expected' => [
			'available'   => false,
			'unavailable' => [ 'Needs HTTPS.' ],
		],
	],
	'testUnavailableShouldListNothingWhenThereIsNoReason' => [
		'config'   => [
			'available' => false,
			'reason'    => '',
		],
		'expected' => [
			'available'   => false,
			'unavailable' => [],
		],
	],
	'testAvailableShouldGiveThePrefillConsentAndJobs' => [
		'config'   => [
			'available'       => true,
			'consent'         => true,
			'recommendations' => [
				'status'          => 'completed',
				'recommendations' => [ [ 'option_slug' => 'minify_css' ], [ 'option_slug' => 'lazyload' ] ],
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
			'options_text' => "minify_css\nlazyload",
			'max_targets'  => 5,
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
];
