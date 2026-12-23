<?php

$ref   = '0f8fad5b-d9cb-469f-a165-70867728950e';
$saved = [
	[ 'id' => 'CONFIG--01HZX0000000000000000000AA', 'state' => 'final', 'ref' => '1b9d6bcd-bbfd-4b2d-9b5d-ab8dfbbd4bed' ],
	[ 'id' => 'CONFIG--01HZX0000000000000000000BB', 'state' => 'abandoned', 'ref' => $ref ],
];

return [
	'testAnExactRestoreShouldBeFull' => [
		'config'   => [
			'saved' => $saved,
			'ref'   => $ref,
			'exact' => true,
		],
		'expected' => [
			'result'          => true,
			'plugin_restored' => [
				'CONFIG--01HZX0000000000000000000AA' => '',
				'CONFIG--01HZX0000000000000000000BB' => 'full',
			],
		],
	],
	'testARestoreWithValuesChangedByAnotherShouldBePartial' => [
		'config'   => [
			'saved' => $saved,
			'ref'   => $ref,
			'exact' => false,
		],
		'expected' => [
			'result'          => true,
			'plugin_restored' => [
				'CONFIG--01HZX0000000000000000000AA' => '',
				'CONFIG--01HZX0000000000000000000BB' => 'partial',
			],
		],
	],
	'testAnUnknownRefShouldChangeNothing' => [
		'config'   => [
			'saved' => $saved,
			'ref'   => '9b2c4a5e-1d3f-4e6a-8b7c-0d1e2f3a4b5c',
			'exact' => true,
		],
		'expected' => [
			'result'          => false,
			'plugin_restored' => [
				'CONFIG--01HZX0000000000000000000AA' => '',
				'CONFIG--01HZX0000000000000000000BB' => '',
			],
		],
	],
	'testAnEmptyRefShouldChangeNothing' => [
		'config'   => [
			'saved' => [ [ 'id' => 'CONFIG--01HZX0000000000000000000AA', 'state' => 'final' ] ],
			'ref'   => '',
			'exact' => true,
		],
		'expected' => [
			'result'          => false,
			'plugin_restored' => [ 'CONFIG--01HZX0000000000000000000AA' => '' ],
		],
	],
];
