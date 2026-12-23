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
	'testShouldDoNothingWithoutCopy' => [
		'config'   => [ 'now' => $now, 'job' => $job() ],
		'expected' => [ 'outcome' => 'done', 'deleted' => false, 'events' => [] ],
	],
	'testAJobFromBeforeTheCopyExistedShouldDoNothing' => [
		'config'   => [ 'now' => $now, 'job' => $job( [ 'ref' => '' ] ), 'snapshot' => $copy() ],
		'expected' => [ 'outcome' => 'done', 'deleted' => false, 'events' => [] ],
	],
	'testACopyOfAnotherJobShouldBeLeftAlone' => [
		'config'   => [ 'now' => $now, 'job' => $job( [ 'ref' => '1b9d6bcd-bbfd-4b2d-9b5d-ab8dfbbd4bed' ] ), 'snapshot' => $copy() ],
		'expected' => [ 'outcome' => 'done', 'deleted' => false, 'events' => [] ],
	],
	'testASavedJobShouldDeleteTheCopyWithoutWrite' => [
		'config'   => [ 'now' => $now, 'job' => $job( [ 'state' => 'final', 'saved' => true ] ), 'snapshot' => $copy() ],
		'expected' => [ 'outcome' => 'done', 'deleted' => true, 'events' => [ 'clear' ] ],
	],
	'testAJobTheServiceProvedRestoredShouldDeleteTheCopyWithoutWrite' => [
		'config'   => [
			'now'      => $now,
			'job'      => $job( [ 'state' => 'final', 'summary' => [ 'restore_verified' => true, 'restore_full' => true ] ] ),
			'snapshot' => $copy(),
		],
		'expected' => [ 'outcome' => 'done', 'deleted' => true, 'events' => [ 'clear' ] ],
	],
	'testAWriteThatChangedTheRowShouldBeChanged' => [
		'config'   => [ 'now' => $now, 'job' => $job(), 'snapshot' => $copy(), 'write' => $ok ],
		'expected' => [ 'outcome' => 'changed', 'deleted' => true, 'marked' => [ $ref, true ], 'events' => [ 'clear' ] ],
	],
	'testADeniedKeyInTheCopyShouldNotBeWritten' => [
		'config'   => [
			'now'      => $now,
			'job'      => $job(),
			'snapshot' => $copy( [ 'values' => [ 'lazyload' => 1, 'consumer_key' => 'dummy' ] ] ),
			'written'  => [ 'lazyload' => 1 ],
			'write'    => $ok,
		],
		'expected' => [ 'outcome' => 'changed', 'deleted' => true, 'marked' => [ $ref, true ], 'events' => [ 'clear' ] ],
	],
	'testASettingAbsentAtStartShouldBeRemovedAndMarkAFullRestoreWhenGone' => [
		'config'   => [
			'now'      => $now,
			'job'      => $job(),
			'snapshot' => $copy( [ 'absent' => [ 'lazyload_css_bg_img', 'consumer_key' ] ] ),
			'unset'    => [ 'lazyload_css_bg_img' ],
			'write'    => $ok,
		],
		'expected' => [ 'outcome' => 'changed', 'deleted' => true, 'marked' => [ $ref, true ], 'events' => [ 'clear' ] ],
	],
	'testASettingAbsentAtStartThatStaysShouldMarkAPartialRestore' => [
		'config'   => [
			'now'      => $now,
			'job'      => $job(),
			'snapshot' => $copy( [ 'absent' => [ 'lazyload_css_bg_img' ] ] ),
			'unset'    => [ 'lazyload_css_bg_img' ],
			'write'    => [ 'ok' => true, 'changed' => true, 'exact' => false ],
		],
		'expected' => [ 'outcome' => 'changed', 'deleted' => true, 'marked' => [ $ref, false ], 'events' => [ 'clear' ] ],
	],
	'testAWriteThatLeftTheRowAsItWasShouldBeDone' => [
		'config'   => [ 'now' => $now, 'job' => $job(), 'snapshot' => $copy(), 'write' => [ 'ok' => true, 'changed' => false, 'exact' => true ] ],
		'expected' => [ 'outcome' => 'done', 'deleted' => true, 'marked' => [ $ref, true ], 'events' => [ 'clear' ] ],
	],
	'testAWriteReadingBackOtherValuesShouldMarkAPartialRestore' => [
		'config'   => [ 'now' => $now, 'job' => $job(), 'snapshot' => $copy(), 'write' => [ 'ok' => true, 'changed' => true, 'exact' => false ] ],
		'expected' => [ 'outcome' => 'changed', 'deleted' => true, 'marked' => [ $ref, false ], 'events' => [ 'clear' ] ],
	],
	'testAFailedWriteShouldKeepTheCopyAndScheduleARetry' => [
		'config'   => [ 'now' => $now, 'job' => $job(), 'snapshot' => $copy(), 'write' => $fail, 'failures' => 1 ],
		'expected' => [ 'outcome' => 'failed', 'deleted' => false, 'events' => [ 'clear', 'schedule:100300' ] ],
	],
	'testTheLastFailedWriteShouldKeepTheCopyAndClearTheEvent' => [
		'config'   => [ 'now' => $now, 'job' => $job(), 'snapshot' => $copy( [ 'attempts' => 2 ] ), 'write' => $fail, 'failures' => 3 ],
		'expected' => [ 'outcome' => 'failed', 'deleted' => false, 'events' => [ 'clear' ] ],
	],
	'testACopyOlderThanADayShouldBeDeletedWithoutWrite' => [
		'config'   => [ 'now' => $now, 'job' => $job(), 'snapshot' => $copy( [ 'taken' => $now - 86401 ] ) ],
		'expected' => [ 'outcome' => 'done', 'deleted' => true, 'events' => [ 'clear' ] ],
	],
	'testACopyWhoseRetryIsNotDueShouldNotBeWrittenAndKeepItsEvent' => [
		'config'   => [ 'now' => $now, 'job' => $job(), 'snapshot' => $copy( [ 'attempts' => 1, 'next_try' => $now + 120 ] ), 'next_scheduled' => $now + 120 ],
		'expected' => [ 'outcome' => 'failed', 'deleted' => false, 'events' => [] ],
	],
	'testACopyWhoseRetryIsNotDueShouldScheduleItsEventWhenMissing' => [
		'config'   => [ 'now' => $now, 'job' => $job(), 'snapshot' => $copy( [ 'attempts' => 1, 'next_try' => $now + 120 ] ) ],
		'expected' => [ 'outcome' => 'failed', 'deleted' => false, 'events' => [ 'clear', 'schedule:100120' ] ],
	],
	'testACopyWhoseRetryIsDueShouldBeWritten' => [
		'config'   => [ 'now' => $now, 'job' => $job(), 'snapshot' => $copy( [ 'attempts' => 1, 'next_try' => $now ] ), 'write' => $ok ],
		'expected' => [ 'outcome' => 'changed', 'deleted' => true, 'marked' => [ $ref, true ], 'events' => [ 'clear' ] ],
	],
];
