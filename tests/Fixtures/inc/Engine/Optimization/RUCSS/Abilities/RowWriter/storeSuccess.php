<?php

return [
	'testShouldFailUnderTheDefaultMinimumSize'      => [
		'config'   => [ 'size' => 149, 'filter' => null ],
		'expected' => 'css_too_small',
	],
	'testShouldGoOnAtTheDefaultMinimumSize'         => [
		'config'   => [ 'size' => 150, 'filter' => null ],
		'expected' => 'write_failed',
	],
	'testShouldFailUnderTheFilteredMinimumSize'     => [
		'config'   => [ 'size' => 299, 'filter' => 300 ],
		'expected' => 'css_too_small',
	],
	'testShouldGoOnAtTheFilteredMinimumSize'        => [
		'config'   => [ 'size' => 300, 'filter' => 300 ],
		'expected' => 'write_failed',
	],
];
