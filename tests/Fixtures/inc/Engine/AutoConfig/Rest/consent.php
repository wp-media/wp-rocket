<?php

return [
	'testShouldSaveTheConsentOfTheCurrentUser'     => [
		'config'   => [ 'params' => [ 'consent' => true ] ],
		'expected' => [
			'status' => 200,
			'action' => [
				'method' => 'consent',
				'args'   => [ 7, true ],
				'return' => [ 'success' => true, 'code' => 'consent' ],
			],
		],
	],
	'testShouldWithdrawTheConsentOfTheCurrentUser' => [
		'config'   => [ 'params' => [ 'consent' => false ] ],
		'expected' => [
			'status' => 200,
			'action' => [
				'method' => 'consent',
				'args'   => [ 7, false ],
				'return' => [ 'success' => true, 'code' => 'consent' ],
			],
		],
	],
	'testAMissingConsentShouldWithdraw'            => [
		'config'   => [ 'params' => [] ],
		'expected' => [
			'status' => 200,
			'action' => [
				'method' => 'consent',
				'args'   => [ 7, false ],
				'return' => [ 'success' => true, 'code' => 'consent' ],
			],
		],
	],
];
