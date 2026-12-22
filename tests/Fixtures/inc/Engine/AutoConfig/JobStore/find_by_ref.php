<?php

$ref = '0f8fad5b-d9cb-469f-a165-70867728950e';

return [
	'testShouldFindTheJobWithTheRef' => [
		'config'   => [
			'saved' => [
				[ 'id' => 'CONFIG--01HZX0000000000000000000AA', 'state' => 'final', 'ref' => '1b9d6bcd-bbfd-4b2d-9b5d-ab8dfbbd4bed' ],
				[ 'id' => 'CONFIG--01HZX0000000000000000000BB', 'state' => 'final', 'ref' => $ref ],
			],
			'ref'   => $ref,
		],
		'expected' => 'CONFIG--01HZX0000000000000000000BB',
	],
	'testShouldFindNothingForAnEmptyRef' => [
		'config'   => [
			'saved' => [
				[ 'id' => 'CONFIG--01HZX0000000000000000000AA', 'state' => 'final' ],
			],
			'ref'   => '',
		],
		'expected' => null,
	],
	'testShouldFindNothingForAnUnknownRef' => [
		'config'   => [
			'saved' => [
				[ 'id' => 'CONFIG--01HZX0000000000000000000AA', 'state' => 'final', 'ref' => $ref ],
			],
			'ref'   => '1b9d6bcd-bbfd-4b2d-9b5d-ab8dfbbd4bed',
		],
		'expected' => null,
	],
];
