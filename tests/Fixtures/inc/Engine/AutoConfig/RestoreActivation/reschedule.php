<?php

$copy = [
	'ref'      => '0f8fad5b-d9cb-469f-a165-70867728950e',
	'taken'    => 1000,
	'values'   => [ 'lazyload' => 1 ],
	'absent'   => [],
	'attempts' => 0,
	'next_try' => 0,
];

return [
	'testAKeptCopyWithoutEventShouldScheduleTheEventNow' => [
		'config'   => [ 'snapshot' => $copy, 'next' => false ],
		'expected' => [ 'scheduled' => true ],
	],
	'testNoCopyShouldScheduleNothing'                    => [
		'config'   => [ 'snapshot' => null, 'next' => false ],
		'expected' => [ 'scheduled' => false ],
	],
	'testAQueuedEventShouldBeKept'                       => [
		'config'   => [ 'snapshot' => $copy, 'next' => 1234 ],
		'expected' => [ 'scheduled' => false ],
	],
];
