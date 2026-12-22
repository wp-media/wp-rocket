<?php

// Deactivation never writes the settings and never revokes (CredentialsSubscriber does): the copy waits for reactivation.
$untouched = [
	'restorer.settle'          => [ 'times' => 0 ],
	'restorer.settle_snapshot' => [ 'times' => 0 ],
	'restorer.discard'         => [ 'times' => 0 ],
	'snapshot.take'            => [ 'times' => 0 ],
	'credentials.revoke'       => [ 'times' => 0 ],
	'client.status'            => [ 'times' => 0 ],
];

return [
	'testShouldAbandonEveryActiveJobAndDropTheEvent' => [
		'config'   => [
			'mocks' => array_merge(
				$untouched,
				[
					'store.lock'          => [
						'times'  => 1,
						'return' => true,
					],
					'store.abandon_active' => [
						'times'  => 1,
						'return' => [],
					],
					'store.abandon_stale'  => [ 'times' => 0 ],
					'store.unlock'         => [ 'times' => 1 ],
				]
			),
		],
		'expected' => [],
	],
	'testABusyLockShouldStillDropTheEvent'           => [
		'config'   => [
			'mocks' => array_merge(
				$untouched,
				[
					'store.lock'          => [
						'times'  => 1,
						'return' => false,
					],
					'store.abandon_active' => [ 'times' => 0 ],
					'store.abandon_stale'  => [ 'times' => 0 ],
					'store.unlock'         => [ 'times' => 0 ],
				]
			),
		],
		'expected' => [],
	],
];
