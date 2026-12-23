<?php

$record = [
	'ref'      => '0f8fad5b-d9cb-469f-a165-70867728950e',
	'taken'    => 1000,
	'values'   => [ 'lazyload' => 1 ],
	'absent'   => [],
	'attempts' => 0,
	'next_try' => 0,
];
$calls  = [
	'cache_delete:options:wp_rocket_auto_config_snapshot',
	'cache_delete:options:notoptions',
];

return [
	'testShouldFindACopyPastTheCache' => [
		'config'   => [ 'stored' => $record ],
		'expected' => [
			'result' => true,
			'stored' => $record,
			'calls'  => $calls,
		],
	],
	'testShouldFindNothingWithoutACopy' => [
		'config'   => [],
		'expected' => [
			'result' => false,
			'stored' => null,
			'calls'  => $calls,
		],
	],
	'testShouldFindACorruptCopyWithoutDeletingIt' => [
		'config'   => [ 'stored' => 'corrupt' ],
		'expected' => [
			'result' => true,
			'stored' => 'corrupt',
			'calls'  => $calls,
		],
	],
];
