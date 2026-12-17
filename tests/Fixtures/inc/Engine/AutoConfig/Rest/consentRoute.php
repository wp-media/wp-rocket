<?php

return [
	'testShouldSaveTheConsent'     => [
		'config'   => [ 'stored' => false, 'params' => [ 'consent' => '1' ] ],
		'expected' => [ 'status' => 200, 'success' => true, 'meta' => '1' ],
	],
	'testShouldWithdrawTheConsent' => [
		'config'   => [ 'stored' => true, 'params' => [ 'consent' => '0' ] ],
		'expected' => [ 'status' => 200, 'success' => true, 'meta' => false ],
	],
	'testShouldRequireTheConsent'  => [
		'config'   => [ 'stored' => false, 'params' => [] ],
		'expected' => [ 'status' => 400, 'code' => 'rest_missing_callback_param' ],
	],
];
