<?php

return [
	'testShouldReturnSameWhenValueIsFalse'  => [
		'config'   => [
			'value' => false,
		],
		'expected' => false,
	],
	'testShouldReturnSameWhenValueIsNull'   => [
		'config'   => [
			'value' => null,
		],
		'expected' => null,
	],
	'testShouldReturnSameWhenValueIsString' => [
		'config'   => [
			'value' => 'abc',
		],
		'expected' => 'abc',
	],
];
