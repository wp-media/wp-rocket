<?php

return [
	'testTheRestoreEventShouldSettleTheStaleJobsAndTheCopy' => [
		'config'   => [],
		'expected' => [
			'calls' => [
				'maybe_abandon_stale' => 1,
				'deactivate'          => 0,
			],
		],
	],
];
