<?php

return [
	'the service job id pattern' => [
		'config'   => [ 'id' => 'CONFIG--01HZX0000000000000000000AA' ],
		'expected' => true,
	],
	'a uuid' => [
		'config'   => [ 'id' => '3f2504e0-4f89-11d3-9a0c-0305e82c3301' ],
		'expected' => false,
	],
	'lowercase letters' => [
		'config'   => [ 'id' => 'CONFIG--01hzx0000000000000000000aa' ],
		'expected' => false,
	],
	'a forbidden letter and a short suffix' => [
		'config'   => [ 'id' => 'CONFIG--01HZX0000000000000000000I' ],
		'expected' => false,
	],
	'a trailing character' => [
		'config'   => [ 'id' => 'CONFIG--01HZX0000000000000000000AAX' ],
		'expected' => false,
	],
	'a path traversal prefix' => [
		'config'   => [ 'id' => '../CONFIG--01HZX0000000000000000000AA' ],
		'expected' => false,
	],
	'an empty string' => [
		'config'   => [ 'id' => '' ],
		'expected' => false,
	],
	'null' => [
		'config'   => [ 'id' => null ],
		'expected' => false,
	],
];
