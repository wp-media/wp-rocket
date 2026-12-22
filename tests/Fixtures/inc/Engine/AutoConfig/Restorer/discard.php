<?php

return [
	'testAStartThatCouldNotGoOnShouldDeleteTheCopyAndItsEvent' => [
		'config'   => [ 'reads' => 0 ],
		'expected' => [
			'outcome' => null,
			'deleted' => true,
			'events'  => [ 'clear' ],
		],
	],
];
