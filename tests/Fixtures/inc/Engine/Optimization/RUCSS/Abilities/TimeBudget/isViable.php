<?php

return [
	'testShouldBeViableWithTheDefaultBudget' => [
		'config'   => [ 'budget' => 38 ],
		'expected' => true,
	],
	'testShouldBeViableWithTheMinimumBudget' => [
		'config'   => [ 'budget' => 20 ],
		'expected' => true,
	],
	'testShouldNotBeViableJustBelowIt'       => [
		'config'   => [ 'budget' => 19 ],
		'expected' => false,
	],
	'testShouldNotBeViableWithA15sLimit'     => [
		'config'   => [ 'budget' => 15 ],
		'expected' => false,
	],
];
