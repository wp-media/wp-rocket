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
];
