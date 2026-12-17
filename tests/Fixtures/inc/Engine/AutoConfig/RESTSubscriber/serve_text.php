<?php

return [
	'testShouldDelegateAndReturnTheAnswerOfTheController'      => [
		'config'   => [ 'served' => false, 'answer' => true ],
		'expected' => [ 'result' => true ],
	],
	'testShouldReturnTheServedValueWhenTheControllerLeavesIt' => [
		'config'   => [ 'served' => false, 'answer' => false ],
		'expected' => [ 'result' => false ],
	],
];
