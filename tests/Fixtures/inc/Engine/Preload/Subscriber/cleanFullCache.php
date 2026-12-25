<?php
return [
	'preloadActivatedShouldChangeStatus' => [
		'config' => [
			'manual_preload' => true,
			'jobs' => [],
			'data' => [
				[
					'url' => 'https://example.org/url',
					'status' => 'completed',
				],
				[
					'url' => 'https://example.org',
					'status' => 'completed',
				],
			]
		],
		'expected' => [
			'exists' => true,
			'data' => [
				[
					'url' => 'https://example.org/url',
					'status' => 'pending',
				],
				[
					'url' => 'https://example.org',
					'status' => 'pending',
				],
			]
		]
	],
	'shouldKeepOnlyLocksWithRunningJob' => [
		'config' => [
			'manual_preload' => true,
			'data' => [
				[ 'url' => 'https://example.org/no-job', 'status' => 'completed', 'is_locked' => true ],
				[ 'url' => 'https://example.org/completed', 'status' => 'completed', 'is_locked' => true ],
				[ 'url' => 'https://example.org/failed', 'status' => 'completed', 'is_locked' => true ],
				[ 'url' => 'https://example.org/to-submit', 'status' => 'completed', 'is_locked' => true ],
				[ 'url' => 'https://example.org/pending', 'status' => 'completed', 'is_locked' => true ],
				[ 'url' => 'https://example.org/in-progress', 'status' => 'completed', 'is_locked' => true ],
			],
			'jobs' => [
				[ 'url' => 'https://example.org/completed', 'job_id' => 'completed', 'queue_name' => 'q', 'is_mobile' => false, 'status' => 'completed', 'hash' => 'h' ],
				[ 'url' => 'https://example.org/failed', 'job_id' => 'failed', 'queue_name' => 'q', 'is_mobile' => false, 'status' => 'failed', 'hash' => 'h' ],
				[ 'url' => 'https://example.org/to-submit', 'job_id' => 'to-submit', 'queue_name' => 'q', 'is_mobile' => false, 'status' => 'to-submit', 'hash' => 'h' ],
				[ 'url' => 'https://example.org/pending', 'job_id' => 'pending', 'queue_name' => 'q', 'is_mobile' => false, 'status' => 'pending', 'hash' => 'h' ],
				[ 'url' => 'https://example.org/in-progress', 'job_id' => 'in-progress', 'queue_name' => 'q', 'is_mobile' => false, 'status' => 'in-progress', 'hash' => 'h' ],
			],
		],
		'expected' => [
			'exists' => true,
			'data' => [
				[ 'url' => 'https://example.org/no-job', 'status' => 'pending', 'is_locked' => false ],
				[ 'url' => 'https://example.org/completed', 'status' => 'pending', 'is_locked' => false ],
				[ 'url' => 'https://example.org/failed', 'status' => 'pending', 'is_locked' => false ],
				[ 'url' => 'https://example.org/to-submit', 'status' => 'pending', 'is_locked' => true ],
				[ 'url' => 'https://example.org/pending', 'status' => 'pending', 'is_locked' => true ],
				[ 'url' => 'https://example.org/in-progress', 'status' => 'pending', 'is_locked' => true ],
			],
		],
	],
	'preloadDisabledShouldStillReleaseOrphanLocks' => [
		'config' => [
			'manual_preload' => false,
			'data' => [
				[ 'url' => 'https://example.org/no-job', 'status' => 'completed', 'is_locked' => true ],
				[ 'url' => 'https://example.org/completed', 'status' => 'completed', 'is_locked' => true ],
				[ 'url' => 'https://example.org/failed', 'status' => 'completed', 'is_locked' => true ],
				[ 'url' => 'https://example.org/to-submit', 'status' => 'completed', 'is_locked' => true ],
				[ 'url' => 'https://example.org/pending', 'status' => 'completed', 'is_locked' => true ],
				[ 'url' => 'https://example.org/in-progress', 'status' => 'completed', 'is_locked' => true ],
			],
			'jobs' => [
				[ 'url' => 'https://example.org/completed', 'job_id' => 'completed', 'queue_name' => 'q', 'is_mobile' => false, 'status' => 'completed', 'hash' => 'h' ],
				[ 'url' => 'https://example.org/failed', 'job_id' => 'failed', 'queue_name' => 'q', 'is_mobile' => false, 'status' => 'failed', 'hash' => 'h' ],
				[ 'url' => 'https://example.org/to-submit', 'job_id' => 'to-submit', 'queue_name' => 'q', 'is_mobile' => false, 'status' => 'to-submit', 'hash' => 'h' ],
				[ 'url' => 'https://example.org/pending', 'job_id' => 'pending', 'queue_name' => 'q', 'is_mobile' => false, 'status' => 'pending', 'hash' => 'h' ],
				[ 'url' => 'https://example.org/in-progress', 'job_id' => 'in-progress', 'queue_name' => 'q', 'is_mobile' => false, 'status' => 'in-progress', 'hash' => 'h' ],
			],
		],
		'expected' => [
			'exists' => true,
			'data' => [
				[ 'url' => 'https://example.org/no-job', 'status' => 'completed', 'is_locked' => false ],
				[ 'url' => 'https://example.org/completed', 'status' => 'completed', 'is_locked' => false ],
				[ 'url' => 'https://example.org/failed', 'status' => 'completed', 'is_locked' => false ],
				[ 'url' => 'https://example.org/to-submit', 'status' => 'completed', 'is_locked' => true ],
				[ 'url' => 'https://example.org/pending', 'status' => 'completed', 'is_locked' => true ],
				[ 'url' => 'https://example.org/in-progress', 'status' => 'completed', 'is_locked' => true ],
			],
		],
	],
];
