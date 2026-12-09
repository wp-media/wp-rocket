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
	'testShouldNotStartWithAShortCappedBudget'   => [
		'config'   => [ 'start' => 100.0, 'now' => 100.0, 'budget' => 15 ],
		'expected' => [ 'remaining' => 7.0, 'can_start' => false, 'elapsed_ms' => 0 ],
	],
];
