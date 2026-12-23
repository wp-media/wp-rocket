<?php

$ref  = '0f8fad5b-d9cb-469f-a165-70867728950e';
$now  = 100000;
$copy = function ( array $fields = [] ) use ( $ref, $now ): array {
	return array_merge(
		[
			'ref'      => $ref,
			'taken'    => $now - 4000,
			'values'   => [ 'lazyload' => 1 ],
			'absent'   => [],
			'attempts' => 0,
			'next_try' => 0,
		],
		$fields
	);
};
$job  = function ( array $fields = [] ) use ( $ref ): array {
	return array_merge(
		[
			'id'              => 'CONFIG--01HZX0000000000000000000AA',
			'started'         => 90000,
			'state'           => 'abandoned',
			'summary'         => null,
			'saved'           => false,
			'plugin_restored' => '',
			'ref'             => $ref,
		],
		$fields
	);
};
$ok   = [ 'ok' => true, 'changed' => true, 'exact' => true ];
$fail = [ 'ok' => false, 'changed' => false, 'exact' => false ];

return [
	'testWithoutCopyStartShouldProceed' => [
		'config'   => [ 'now' => $now ],
		'expected' => [ 'outcome' => true, 'deleted' => false, 'events' => [] ],
	],
	'testACopyOlderThanADayShouldBeDeletedNotRestoredAndStartShouldProceed' => [
		'config'   => [ 'now' => $now, 'snapshot' => $copy( [ 'taken' => $now - 86401 ] ), 'found' => $job() ],
		'expected' => [ 'outcome' => true, 'deleted' => true, 'events' => [ 'clear' ] ],
	],
	'testACopyJustUnderADayOldShouldBeRestored' => [
		'config'   => [ 'now' => $now, 'snapshot' => $copy( [ 'taken' => $now - 86400 ] ), 'write' => $ok ],
		'expected' => [ 'outcome' => true, 'deleted' => true, 'marked' => [ $ref, true ], 'events' => [ 'clear' ] ],
	],
	'testTheCopyOfAJobThatIsOverShouldBeRestored' => [
		'config'   => [ 'now' => $now, 'snapshot' => $copy(), 'found' => $job(), 'write' => $ok ],
		'expected' => [ 'outcome' => true, 'deleted' => true, 'marked' => [ $ref, true ], 'events' => [ 'clear' ] ],
	],
	'testTheCopyOfASavedJobShouldBeDeletedWithoutWrite' => [
		'config'   => [ 'now' => $now, 'snapshot' => $copy(), 'found' => $job( [ 'state' => 'final', 'saved' => true ] ) ],
		'expected' => [ 'outcome' => true, 'deleted' => true, 'events' => [ 'clear' ] ],
	],
	'testUsedUpAttemptsShouldStillBeTried' => [
		'config'   => [ 'now' => $now, 'snapshot' => $copy( [ 'attempts' => 3 ] ), 'found' => $job(), 'write' => $ok ],
		'expected' => [ 'outcome' => true, 'deleted' => true, 'marked' => [ $ref, true ], 'events' => [ 'clear' ] ],
	],
	'testAFailedWriteShouldKeepTheCopyAndRefuseStart' => [
		'config'   => [ 'now' => $now, 'snapshot' => $copy( [ 'attempts' => 3 ] ), 'found' => $job(), 'write' => $fail, 'failures' => 4 ],
		'expected' => [ 'outcome' => false, 'deleted' => false, 'events' => [ 'clear' ] ],
	],
	'testStartShouldTryACopyWhoseRetryIsNotDue' => [
		'config'   => [ 'now' => $now, 'snapshot' => $copy( [ 'attempts' => 1, 'next_try' => $now + 120 ] ), 'found' => $job(), 'write' => $ok ],
		'expected' => [ 'outcome' => true, 'deleted' => true, 'marked' => [ $ref, true ], 'events' => [ 'clear' ] ],
	],
	'testStartShouldTryACopyWithoutJobWhoseRetryIsNotDue' => [
		'config'   => [ 'now' => $now, 'snapshot' => $copy( [ 'attempts' => 1, 'next_try' => $now + 120 ] ), 'write' => $ok ],
		'expected' => [ 'outcome' => true, 'deleted' => true, 'marked' => [ $ref, true ], 'events' => [ 'clear' ] ],
	],
];
