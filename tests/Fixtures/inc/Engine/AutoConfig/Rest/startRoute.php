<?php

return [
	'testShouldRefuseAFieldThatIsNotATextWith400'                          => [
		'config'   => [ 'params' => [ 'options' => [ 'a' ] ], 'unavailable' => false ],
		'expected' => [ 'status' => 400, 'code' => 'rest_invalid_param' ],
	],
	'testShouldAnswerWithTheReasonAndSaveNothingWhenTheFeatureIsUnavailable' => [
		'config'   => [ 'params' => [], 'unavailable' => true ],
		'expected' => [ 'status' => 503, 'success' => false, 'code' => 'unavailable' ],
	],
	'testShouldIgnoreThePagesFieldOfAnOlderScript'                         => [
		'config'   => [ 'params' => [ 'pages' => "https://other.example.org/x/\n/a/\n/b/\n/c/\n/d/" ], 'unavailable' => true ],
		'expected' => [ 'status' => 503, 'success' => false, 'code' => 'unavailable' ],
	],
	'testSettingsThatCannotBeCopiedShouldRefuseTheStartWith503'            => [
		'config'   => [ 'params' => [], 'unavailable' => false, 'refuse' => 'snapshot' ],
		'expected' => [
			'status'  => 503,
			'success' => false,
			'code'    => 'snapshot_failed',
			'message' => 'The test could not start because your current settings could not be saved first. Try again in a moment.',
		],
	],
	'testACopyThatCannotBePutBackShouldRefuseTheStartWith409'              => [
		'config'   => [ 'params' => [], 'unavailable' => false, 'refuse' => 'restore' ],
		'expected' => [
			'status'  => 409,
			'success' => false,
			'code'    => 'restore_failed',
			'message' => 'The test could not start because the settings saved before your last test could not be put back. Check your WP Rocket settings and try again. If this keeps happening, contact support.',
		],
	],
];
