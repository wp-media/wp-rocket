<?php

$id_1    = 'CONFIG--01HZX0000000000000000000AA';
$tracked = [
	'id'      => $id_1,
	'user_id' => 0,
	'started' => 5000,
	'state'   => 'running',
];

return [
	'testTrackExistingShouldTurnTheStartingRecordIntoTheServiceJob' => [
		'config'   => [
			'starting' => [],
			'id'       => $id_1,
		],
		'expected' => [
			'result' => true,
			'count'  => 1,
			'first'  => $tracked,
		],
	],
	'testTrackExistingShouldReuseTheRecordThatAlreadyHasTheId' => [
		'config'   => [
			'job'      => [ 'finished' => true ],
			'starting' => [ 'started' => 2000 ],
			'id'       => $id_1,
		],
		'expected' => [
			'result' => true,
			'count'  => 1,
			'first'  => $tracked,
		],
	],
	'testTrackExistingShouldRefuseAnInvalidId' => [
		'config'   => [
			'starting' => [],
			'id'       => '3f2504e0-4f89-11d3-9a0c-0305e82c3301',
		],
		'expected' => [
			'result' => false,
			'first'  => [ 'state' => 'starting' ],
		],
	],
];
