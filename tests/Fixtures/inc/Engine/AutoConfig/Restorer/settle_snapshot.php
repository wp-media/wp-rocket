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
	'testWithoutCopyShouldClearTheEvent' => [
		'config'   => [ 'now' => $now ],
		'expected' => [ 'outcome' => 'done', 'deleted' => false, 'events' => [ 'clear' ] ],
	],
	'testACopyOlderThanADayShouldBeDeletedWithoutWrite' => [
		'config'   => [ 'now' => $now, 'snapshot' => $copy( [ 'taken' => $now - 86401 ] ), 'found' => $job() ],
		'expected' => [ 'outcome' => 'done', 'deleted' => true, 'events' => [ 'clear' ] ],
	],
	'testUsedUpAttemptsShouldFailWithoutWrite' => [
		'config'   => [ 'now' => $now, 'snapshot' => $copy( [ 'attempts' => 3 ] ), 'found' => $job() ],
		'expected' => [ 'outcome' => 'failed', 'deleted' => false, 'events' => [] ],
	],
	'testACopyOfAnActiveJobShouldWaitUntilTheJobIsStale' => [
		'config'   => [ 'now' => $now, 'snapshot' => $copy(), 'found' => $job( [ 'state' => 'running', 'started' => $now - 100 ] ) ],
		'expected' => [ 'outcome' => 'done', 'deleted' => false, 'events' => [ 'clear', 'schedule:103560' ] ],
	],
	'testAnEventAlreadyAtTheSameTimeShouldNotBeRescheduled' => [
		'config'   => [
			'now'            => $now,
			'snapshot'       => $copy(),
			'found'          => $job( [ 'state' => 'running', 'started' => $now - 100 ] ),
			'next_scheduled' => 103560,
		],
		'expected' => [ 'outcome' => 'done', 'deleted' => false, 'events' => [] ],
	],
	'testACopyOfAJobThatIsOverShouldBeRestored' => [
		'config'   => [ 'now' => $now, 'snapshot' => $copy(), 'found' => $job(), 'write' => $ok ],
		'expected' => [ 'outcome' => 'changed', 'deleted' => true, 'marked' => [ $ref, true ], 'events' => [ 'clear' ] ],
	],
	'testAYoungCopyWithoutJobShouldWaitUntilItIsDue' => [
		'config'   => [ 'now' => $now, 'snapshot' => $copy( [ 'taken' => $now - 100 ] ) ],
		'expected' => [ 'outcome' => 'done', 'deleted' => false, 'events' => [ 'clear', 'schedule:103560' ] ],
	],
	'testADueCopyWithoutJobShouldBeRestored' => [
		'config'   => [ 'now' => $now, 'snapshot' => $copy( [ 'taken' => $now - 3660 ] ), 'write' => $ok ],
		'expected' => [ 'outcome' => 'changed', 'deleted' => true, 'marked' => [ $ref, true ], 'events' => [ 'clear' ] ],
	],
	'testACopyJustUnderADayOldShouldBeRestored' => [
		'config'   => [ 'now' => $now, 'snapshot' => $copy( [ 'taken' => $now - 86400 ] ), 'write' => $ok ],
		'expected' => [ 'outcome' => 'changed', 'deleted' => true, 'marked' => [ $ref, true ], 'events' => [ 'clear' ] ],
	],
	'testAFailedWriteShouldScheduleARetry' => [
		'config'   => [ 'now' => $now, 'snapshot' => $copy(), 'found' => $job(), 'write' => $fail, 'failures' => 2 ],
		'expected' => [ 'outcome' => 'failed', 'deleted' => false, 'events' => [ 'clear', 'schedule:100300' ] ],
	],
	'testADueCopyWithoutJobWhoseRetryIsNotDueShouldNotBeWritten' => [
		'config'   => [ 'now' => $now, 'snapshot' => $copy( [ 'taken' => $now - 3660, 'attempts' => 1, 'next_try' => $now + 120 ] ), 'next_scheduled' => $now + 120 ],
		'expected' => [ 'outcome' => 'failed', 'deleted' => false, 'events' => [] ],
	],
	'testAnActiveJobAlreadyStaleShouldScheduleTheEventAMinuteFromNowNotInThePast' => [
		'config'   => [ 'now' => $now, 'snapshot' => $copy(), 'found' => $job( [ 'state' => 'running', 'started' => $now - 7200 ] ) ],
		'expected' => [ 'outcome' => 'done', 'deleted' => false, 'events' => [ 'clear', 'schedule:100060' ] ],
	],
];
