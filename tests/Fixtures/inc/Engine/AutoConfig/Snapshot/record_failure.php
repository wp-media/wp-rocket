<?php

$record = [
	'ref'      => '0f8fad5b-d9cb-469f-a165-70867728950e',
	'taken'    => 1000,
	'values'   => [ 'lazyload' => 1 ],
	'absent'   => [],
	'attempts' => 1,
	'next_try' => 0,
];

return [
	'testShouldCountOneMoreFailureOnTheExistingRow' => [
		'config'   => [ 'stored' => $record, 'now' => 2000 ],
		'expected' => [
			'result' => 2,
			'stored' => array_merge( $record, [ 'attempts' => 2, 'next_try' => 2300 ] ),
		],
	],
	'testShouldGiveZeroWithoutCopy' => [
		'config'   => [],
		'expected' => [
			'result' => 0,
			'stored' => null,
		],
	],
];
