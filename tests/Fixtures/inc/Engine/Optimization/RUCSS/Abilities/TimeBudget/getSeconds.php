<?php

return [
	'testShouldGiveTheDefaultWithoutExecutionLimit'   => [
		'config'   => [ 'filter' => null, 'max_execution_time' => 0 ],
		'expected' => 38,
	],
	'testShouldClampTheFilteredBudgetToTheMaximum'    => [
		'config'   => [ 'filter' => 100, 'max_execution_time' => 0 ],
		'expected' => 55,
	],
	'testShouldClampTheFilteredBudgetToTheMinimum'    => [
		'config'   => [ 'filter' => 5, 'max_execution_time' => 0 ],
		'expected' => 21,
	],
	'testShouldClampAFiltered20sBudgetToTheMinimum'   => [
		'config'   => [ 'filter' => 20, 'max_execution_time' => 0 ],
		'expected' => 21,
	],
	'testShouldKeepAFiltered21sBudget'                => [
		'config'   => [ 'filter' => 21, 'max_execution_time' => 0 ],
		'expected' => 21,
	],
	'testShouldCapTheBudgetByTheExecutionLimit'       => [
		'config'   => [ 'filter' => null, 'max_execution_time' => 30 ],
		'expected' => 30,
	],
	'testShouldCapTheBudgetBelowTheMinimum'           => [
		'config'   => [ 'filter' => null, 'max_execution_time' => 15 ],
		'expected' => 15,
	],
	'testShouldKeepTheBudgetUnderAHigherLimit'        => [
		'config'   => [ 'filter' => 45, 'max_execution_time' => 60 ],
		'expected' => 45,
	],
];
