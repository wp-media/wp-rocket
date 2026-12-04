<?php

$insert = '/INSERT IGNORE/';

return [
	'testShouldReleaseOnlyTheLockItTook' => [
		'config'   => [
			'locks'   => [ 1000 ],
			'unlocks' => 1,
			'queries' => [ [ 'result' => 1 ] ],
			'delete'  => '1000',
		],
		'expected' => [ true ],
	],
	'testShouldReleaseWithTheTakenOverValue' => [
		'config'   => [
			'locks'   => [ 1000 ],
			'unlocks' => 1,
			'queries' => [
				[
					'pattern' => $insert,
					'result'  => 0,
				],
				[
					'pattern' => '/UPDATE/',
					'result'  => 1,
				],
			],
			'get_var' => '800',
			'delete'  => '1000',
		],
		'expected' => [ true ],
	],
	'testShouldRemoveNothingWhenThisInstanceTookNoLock' => [
		'config'   => [
			'locks'   => [],
			'unlocks' => 1,
			'delete'  => null,
		],
		'expected' => [],
	],
	'testAFailedSecondLockShouldKeepTheValueOfTheFirst' => [
		'config'   => [
			'locks'   => [ 1000, 1010 ],
			'unlocks' => 1,
			'queries' => [
				[
					'pattern' => '/INSERT IGNORE.*1000/s',
					'result'  => 1,
				],
				[
					'pattern' => '/INSERT IGNORE.*1010/s',
					'result'  => 0,
				],
			],
			'get_var' => '1000',
			'delete'  => '1000',
		],
		'expected' => [ true, false ],
	],
	'testShouldForgetTheValueAfterReleasing' => [
		'config'   => [
			'locks'   => [ 1000 ],
			'unlocks' => 2,
			'queries' => [ [ 'result' => 1 ] ],
			'delete'  => '1000',
		],
		'expected' => [ true ],
	],
];
