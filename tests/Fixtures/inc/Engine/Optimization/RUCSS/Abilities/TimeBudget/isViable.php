<?php

return [
	'testShouldBeViableWithTheDefaultBudget'              => [
		'config'   => [ 'budget' => 38 ],
		'expected' => true,
	],
	'testShouldBeViableWithTheMinimumBudget'              => [
		'config'   => [ 'budget' => 21 ],
		'expected' => true,
	],
	'testShouldNotBeViableWithExactlyReservePlusMinimum'  => [
		'config'   => [ 'budget' => 20 ],
		'expected' => false,
	],
	'testShouldNotBeViableWith19Seconds'                  => [
		'config'   => [ 'budget' => 19 ],
		'expected' => false,
	],
	'testShouldNotBeViableWithA15sLimit'                  => [
		'config'   => [ 'budget' => 15 ],
		'expected' => false,
	],
];
