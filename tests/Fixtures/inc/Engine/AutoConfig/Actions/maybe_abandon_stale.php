<?php

$job = [
	'id'          => 'CONFIG--01HZX0000000000000000000AA',
	'user_id'     => 7,
	'service_url' => 'https://service.example.com',
	'started'     => 1000000,
	'state'       => 'running',
	'step'        => '',
	'error'       => '',
	'summary'     => null,
];

$lock = [
	'store.lock'   => [
		'times'  => 1,
		'return' => true,
	],
	'store.unlock' => [ 'times' => 1 ],
];

return [
	'testTheSettingsPageShouldTakeNoLockWithoutAStaleJob'     => [
		'config'   => [
			'mocks' => [
				'store.has_stale'     => [
					'times'  => 1,
					'return' => false,
				],
				'store.lock'          => [ 'times' => 0 ],
				'store.abandon_stale' => [ 'times' => 0 ],
				'credentials.revoke'  => [ 'times' => 0 ],
			],
		],
		'expected' => [],
	],
	'testTheSettingsPageShouldSkipQuietlyWhenTheLockIsBusy'   => [
		'config'   => [
			'mocks' => [
				'store.has_stale'     => [ 'return' => true ],
				'store.lock'          => [
					'times'  => 1,
					'return' => false,
				],
				'store.abandon_stale' => [ 'times' => 0 ],
				'store.unlock'        => [ 'times' => 0 ],
			],
		],
		'expected' => [],
	],
	'testTheSettingsPageShouldAbandonAStaleJobAndRevoke'      => [
		'config'   => [
			'mocks' => array_merge(
				$lock,
				[
					'store.has_stale'     => [ 'return' => true ],
					'store.abandon_stale' => [
						'times'  => 1,
						'return' => [ $job ],
					],
					'credentials.revoke'  => [ 'times' => 1 ],
				]
			),
		],
		'expected' => [],
	],
	'testTheSettingsPageShouldNotRevokeWhenNothingWasAbandoned' => [
		'config'   => [
			'mocks' => array_merge(
				$lock,
				[
					'store.has_stale'     => [ 'return' => true ],
					'store.abandon_stale' => [
						'times'  => 1,
						'return' => [],
					],
					'credentials.revoke'  => [ 'times' => 0 ],
				]
			),
		],
		'expected' => [],
	],
];
