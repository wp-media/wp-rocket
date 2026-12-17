<?php

return [
	'final job is marked saved' => [
		'config'   => [ 'saved' => [ [ 'id' => 'CONFIG--01HZX0000000000000000000AA', 'state' => 'final', 'service_state' => 'succeeded', 'saved' => false, 'started' => 1000, 'settings' => [ [ 'option' => 'lazyload', 'status' => 'enabled' ] ] ] ] ],
		'expected' => [ 'result' => true, 'writes' => 1, 'saved' => true ],
	],
	'active job is refused' => [
		'config'   => [ 'saved' => [ [ 'id' => 'CONFIG--01HZX0000000000000000000AA', 'state' => 'running', 'service_state' => 'running', 'saved' => false, 'started' => 1000, 'settings' => [ [ 'option' => 'lazyload', 'status' => 'enabled' ] ] ] ] ],
		'expected' => [ 'result' => false, 'writes' => 0, 'saved' => false ],
	],
	'already saved is refused' => [
		'config'   => [ 'saved' => [ [ 'id' => 'CONFIG--01HZX0000000000000000000AA', 'state' => 'final', 'service_state' => 'succeeded', 'saved' => true, 'started' => 1000, 'settings' => [ [ 'option' => 'lazyload', 'status' => 'enabled' ] ] ] ] ],
		'expected' => [ 'result' => false, 'writes' => 0, 'saved' => true ],
	],
	'unknown id' => [
		'config'   => [ 'saved' => [ [ 'id' => 'CONFIG--01HZX0000000000000000000AA', 'state' => 'final', 'service_state' => 'succeeded', 'saved' => false, 'started' => 1000, 'settings' => [ [ 'option' => 'lazyload', 'status' => 'enabled' ] ] ] ], 'id' => 'CONFIG--01HZX0000000000000000000BB' ],
		'expected' => [ 'result' => false, 'writes' => 0, 'saved' => false ],
	],
];
