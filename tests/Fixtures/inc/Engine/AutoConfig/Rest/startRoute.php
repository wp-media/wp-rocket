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
];
