<?php

/**
 * Builds the steps list of a service status answer: each item is a type, or [ type, decision ] for a done `decide`.
 */
$steps = function ( array $items ): array {
	return array_map(
		function ( $item ) {
			if ( is_array( $item ) ) {
				return [
					'type'   => $item[0],
					'status' => 'done',
					'result' => [ 'decision' => $item[1] ],
				];
			}

			return [
				'type'   => $item,
				'status' => 'done',
			];
		},
		$items
	);
};

$analyze  = [ 'preflight', 'snapshot', 'baseline', 'stability', 'stability' ];
$clean    = [ 'plan', 'apply', 'check', [ 'decide', 'clean' ] ];
$pending  = [ 1 => 'pending', 2 => 'pending', 3 => 'pending', 4 => 'pending' ];

return [
	'testAQueuedJobWithoutStepsShouldHaveEveryStepPending' => [
		'config'   => [
			'steps' => [],
			'state' => 'queued',
		],
		'expected' => $pending,
	],
	'testARunningJobWithoutAKnownStepShouldBeAnalyzing' => [
		'config'   => [
			'steps' => $steps( [ 'screenshot_v2' ] ),
			'state' => 'running',
		],
		'expected' => [ 1 => 'running', 2 => 'pending', 3 => 'pending', 4 => 'pending' ],
	],
	'testTheAnalysisStepsShouldMapToStepOne' => [
		'config'   => [
			'steps' => $steps( $analyze ),
			'state' => 'running',
		],
		'expected' => [ 1 => 'running', 2 => 'pending', 3 => 'pending', 4 => 'pending' ],
	],
	'testTheFirstTestShouldMapToStepTwo' => [
		'config'   => [
			'steps' => $steps( array_merge( $analyze, [ 'plan', 'apply', 'wait_cron', 'check' ] ) ),
			'state' => 'running',
		],
		'expected' => [ 1 => 'done', 2 => 'running', 3 => 'pending', 4 => 'pending' ],
	],
	'testAPendingDecideWithoutDecisionShouldStayInStepTwo' => [
		'config'   => [
			'steps' => array_merge(
				$steps( array_merge( $analyze, [ 'plan', 'apply', 'check' ] ) ),
				[
					[
						'type'   => 'decide',
						'status' => 'ready',
						'result' => null,
					],
				]
			),
			'state' => 'running',
		],
		'expected' => [ 1 => 'done', 2 => 'running', 3 => 'pending', 4 => 'pending' ],
	],
	'testAllCleanShouldSkipStepThreeWhileTheSummaryRuns' => [
		'config'   => [
			'steps' => $steps( array_merge( $analyze, $clean, $clean, [ 'finalize' ] ) ),
			'state' => 'running',
		],
		'expected' => [ 1 => 'done', 2 => 'done', 3 => 'skipped', 4 => 'running' ],
	],
	'testAllCleanShouldSkipStepThreeOnceFinished' => [
		'config'   => [
			'steps' => $steps( array_merge( $analyze, $clean, $clean, [ 'finalize' ] ) ),
			'state' => 'succeeded',
		],
		'expected' => [ 1 => 'done', 2 => 'done', 3 => 'skipped', 4 => 'done' ],
	],
	'testASplitShouldStartStepThreeAndKeepTheRetestsInIt' => [
		'config'   => [
			'steps' => $steps( array_merge( $analyze, [ 'plan', 'apply', 'check', [ 'decide', 'split' ], 'apply', 'check' ] ) ),
			'state' => 'running',
		],
		'expected' => [ 1 => 'done', 2 => 'done', 3 => 'running', 4 => 'pending' ],
	],
	'testASplitThenACleanHalfShouldEndWithStepThreeDone' => [
		'config'   => [
			'steps' => $steps( array_merge( $analyze, [ 'plan', 'apply', 'check', [ 'decide', 'split' ], 'apply', 'check', [ 'decide', 'halfA_clean' ], 'apply', 'check', [ 'decide', 'clean' ], 'finalize' ] ) ),
			'state' => 'succeeded',
		],
		'expected' => [ 1 => 'done', 2 => 'done', 3 => 'done', 4 => 'done' ],
	],
	'testADisabledSettingShouldEndWithStepThreeDone' => [
		'config'   => [
			'steps' => $steps( array_merge( $analyze, [ 'plan', 'apply', 'check', [ 'decide', 'disable' ], 'finalize' ] ) ),
			'state' => 'succeeded',
		],
		'expected' => [ 1 => 'done', 2 => 'done', 3 => 'done', 4 => 'done' ],
	],
	'testAnUnknownStepInTheMiddleShouldBeIgnored' => [
		'config'   => [
			'steps' => $steps( array_merge( [ 'preflight', 'screenshot_v2' ], [ 'snapshot', 'baseline', 'stability', 'plan', 'apply' ] ) ),
			'state' => 'running',
		],
		'expected' => [ 1 => 'done', 2 => 'running', 3 => 'pending', 4 => 'pending' ],
	],
	'testAnUnknownCurrentStepShouldKeepTheLastKnownState' => [
		'config'   => [
			'steps' => $steps( array_merge( $analyze, [ 'plan', 'apply', 'screenshot_v2' ] ) ),
			'state' => 'running',
		],
		'expected' => [ 1 => 'done', 2 => 'running', 3 => 'pending', 4 => 'pending' ],
	],
	'testAShortCircuitAfterTheSnapshotShouldSkipStepsTwoAndThree' => [
		'config'   => [
			'steps' => $steps( [ 'preflight', 'snapshot', 'finalize' ] ),
			'state' => 'succeeded',
		],
		'expected' => [ 1 => 'done', 2 => 'skipped', 3 => 'skipped', 4 => 'done' ],
	],
	'testAFailureInTheBaselineShouldSkipStepsTwoAndThree' => [
		'config'   => [
			'steps' => array_merge(
				$steps( [ 'preflight', 'snapshot' ] ),
				[
					[
						'type'   => 'baseline',
						'status' => 'failed',
						'error'  => 'baseline_failed',
					],
				],
				$steps( [ 'finalize' ] )
			),
			'state' => 'failed',
		],
		'expected' => [ 1 => 'done', 2 => 'skipped', 3 => 'skipped', 4 => 'done' ],
	],
	'testAFinalStateWithoutAFinalizeStepShouldStillEnd' => [
		'config'   => [
			'steps' => $steps( array_merge( $analyze, [ 'plan', 'apply' ] ) ),
			'state' => 'cancelled',
		],
		'expected' => [ 1 => 'done', 2 => 'done', 3 => 'skipped', 4 => 'done' ],
	],
	'testMalformedStepsShouldBeIgnored' => [
		'config'   => [
			'steps' => [ 'preflight', null, [ 'type' => 42 ], [ 'status' => 'done' ], [ 'type' => [ 'plan' ] ], [ 'type' => 'decide', 'result' => 'split' ], [ 'type' => 'decide', 'result' => [ 'decision' => [ 'split' ] ] ] ],
			'state' => 'queued',
		],
		'expected' => [ 1 => 'done', 2 => 'running', 3 => 'pending', 4 => 'pending' ],
	],
	'testStepsThatAreNotAListShouldBeIgnored' => [
		'config'   => [
			'steps' => 'preflight',
			'state' => 'queued',
		],
		'expected' => $pending,
	],
];
