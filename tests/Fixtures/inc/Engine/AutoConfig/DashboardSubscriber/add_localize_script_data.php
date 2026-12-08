<?php

return [
	'testShouldAddTheTextsForAUserWhoCanManageTheOptions' => [
		'config'   => [ 'capable' => true, 'data' => [ 'nonce' => 'abc' ] ],
		'expected' => [ 'nonce' => 'abc', 'auto_config' => [ 'working' => 'Working...' ] ],
	],
	'testShouldLeaveTheDataAloneForOtherUsers' => [
		'config'   => [ 'capable' => false, 'data' => [ 'nonce' => 'abc' ] ],
		'expected' => [ 'nonce' => 'abc' ],
	],
];
