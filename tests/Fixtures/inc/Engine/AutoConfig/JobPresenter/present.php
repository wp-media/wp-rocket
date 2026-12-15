<?php

$targets = [
	[
		'id'  => 'home',
		'url' => 'https://site.example.com/',
	],
	[
		'id'  => 'post',
		'url' => 'https://site.example.com/hello/',
	],
];

return [
	'testShouldPassTheTargetsThrough' => [
		'config'   => [
			'job' => [
				'id'      => 'CONFIG--01HZX0000000000000000000AA',
				'started' => 86400,
				'state'   => 'running',
				'targets' => $targets,
			],
		],
		'expected' => [ 'targets' => $targets ],
	],
	'testAJobWithoutTargetsShouldHaveAnEmptyList' => [
		'config'   => [ 'job' => [ 'id' => '', 'started' => 0, 'state' => 'starting' ] ],
		'expected' => [ 'targets' => [] ],
	],
	'testShouldAddTheDisplayFields' => [
		'config'   => [
			'job' => [
				'id'      => 'CONFIG--01HZX0000000000000000000AA',
				'started' => 86400,
				'state'   => 'final',
				'step'    => 'done',
				'summary' => [
					'outcome'          => 'improved',
					'restore_verified' => true,
					'enabled'          => 3,
					'disabled'         => 1,
					'failure_reason'   => '',
				],
			],
		],
		'expected' => [
			'started_label'    => '1970-01-02 00:00',
			'state_label'      => 'Finished',
			'summary_text'     => 'Outcome: improved. Site restored: Yes. Enabled: 3, disabled: 1.',
			'log_url_contains' => 'jobs/CONFIG--01HZX0000000000000000000AA/log',
		],
	],
	'testAJobWithoutResultOrServiceIdShouldHaveNoSummaryNorLog' => [
		'config'   => [ 'job' => [ 'id' => '', 'started' => 0, 'state' => 'starting', 'summary' => null ] ],
		'expected' => [
			'summary_text'  => '',
			'log_url'       => '',
			'started_label' => '',
			'state_label'   => 'Starting',
		],
	],
];
