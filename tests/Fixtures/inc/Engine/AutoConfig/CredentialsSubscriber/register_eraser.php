<?php

return [
	'testShouldDelegateTheEraser' => [
		'config'   => [
			'erasers'          => [],
			'delegate_returns' => [ 'x' => 1 ],
		],
		'expected' => [ 'x' => 1 ],
	],
];
