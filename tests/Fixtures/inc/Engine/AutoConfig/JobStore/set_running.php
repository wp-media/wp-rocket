<?php

$id_1 = 'CONFIG--01HZX0000000000000000000AA';
$id_2 = 'CONFIG--01HZX0000000000000000000BB';

return [
	'an invalid id is refused' => [
		'config'   => [
			'starting' => [],
			'id'       => 'not-a-job-id',
		],
		'expected' => [ 'result' => false ],
	],
	'the starting job becomes the running service job' => [
		'config'   => [
			'starting' => [],
			'id'       => $id_1,
		],
		'expected' => [
			'result' => true,
			'job'    => [ 'state' => 'running' ],
		],
	],
	'no starting job left' => [
		'config'   => [
			'starting' => [],
			'prior'    => [ $id_1 ],
			'id'       => $id_2,
		],
		'expected' => [ 'result' => false ],
	],
];
