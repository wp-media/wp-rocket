<?php

return [
	'no job' => [
		'config'   => [ 'saved' => [] ],
		'expected' => [ 'id' => null ],
	],
	'the newest of several' => [
		'config'   => [ 'saved' => [ [ 'id' => 'CONFIG--01HZX0000000000000000000AA', 'state' => 'final', 'service_state' => 'succeeded', 'saved' => false, 'started' => 1000, 'settings' => [ [ 'option' => 'lazyload', 'status' => 'enabled' ] ] ], [ 'id' => 'CONFIG--01HZX0000000000000000000BB', 'state' => 'final', 'service_state' => 'succeeded', 'saved' => false, 'started' => 1000, 'settings' => [ [ 'option' => 'lazyload', 'status' => 'enabled' ] ] ] ] ],
		'expected' => [ 'id' => 'CONFIG--01HZX0000000000000000000BB' ],
	],
	'one job' => [
		'config'   => [ 'saved' => [ [ 'id' => 'CONFIG--01HZX0000000000000000000AA', 'state' => 'final', 'service_state' => 'succeeded', 'saved' => false, 'started' => 1000, 'settings' => [ [ 'option' => 'lazyload', 'status' => 'enabled' ] ] ] ] ],
		'expected' => [ 'id' => 'CONFIG--01HZX0000000000000000000AA' ],
	],
];
