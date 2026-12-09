<?php

return [
	'testShouldKeepTheReserveAtTheStart'         => [
		'config'   => [ 'start' => 100.0, 'now' => 100.0, 'budget' => 38 ],
		'expected' => [ 'remaining' => 30.0, 'can_start' => true, 'elapsed_ms' => 0 ],
	],
	'testShouldStartWithExactly12SecondsLeft'    => [
		'config'   => [ 'start' => 100.0, 'now' => 118.0, 'budget' => 38 ],
		'expected' => [ 'remaining' => 12.0, 'can_start' => true, 'elapsed_ms' => 18000 ],
	],
	'testShouldNotStartUnder12SecondsLeft'       => [
		'config'   => [ 'start' => 100.0, 'now' => 118.5, 'budget' => 38 ],
		'expected' => [ 'remaining' => 11.5, 'can_start' => false, 'elapsed_ms' => 18500 ],
	],
	'testShouldStartAfterHalfASecondWithTheMinimumBudget' => [
		'config'   => [ 'start' => 100.0, 'now' => 100.5, 'budget' => 21 ],
		'expected' => [ 'remaining' => 12.5, 'can_start' => true, 'elapsed_ms' => 500 ],
	],
	'testShouldNotStartAfterMoreThanASecondWithTheMinimumBudget' => [
		'config'   => [ 'start' => 100.0, 'now' => 101.5, 'budget' => 21 ],
		'expected' => [ 'remaining' => 11.5, 'can_start' => false, 'elapsed_ms' => 1500 ],
	],
	'testShouldNotStartAfterAFewMillisecondsWith20Seconds' => [
		'config'   => [ 'start' => 100.0, 'now' => 100.005, 'budget' => 20 ],
		'expected' => [ 'remaining' => 11.995, 'can_start' => false, 'elapsed_ms' => 5 ],
	],
	'testShouldNotStartWithAShortCappedBudget'   => [
		'config'   => [ 'start' => 100.0, 'now' => 100.0, 'budget' => 15 ],
		'expected' => [ 'remaining' => 7.0, 'can_start' => false, 'elapsed_ms' => 0 ],
	],
];
