<?php

return [
	'shouldTruncateEveryExistingTable'      => [
		'config'   => [
			'old_version'  => '3.24.4',
			'tables_exist' => [ true, true ],
		],
		'expected' => [
			'truncated' => [ true, true ],
		],
	],
	'shouldSkipMissingTables'               => [
		'config'   => [
			'old_version'  => '3.24.4',
			'tables_exist' => [ true, false ],
		],
		'expected' => [
			'truncated' => [ true, false ],
		],
	],
	'shouldDoNothingWhenUpgradingFrom3.24.5' => [
		'config'   => [
			'old_version'  => '3.24.5',
			'tables_exist' => [ true, true ],
		],
		'expected' => [
			'truncated' => [ false, false ],
		],
	],
];
