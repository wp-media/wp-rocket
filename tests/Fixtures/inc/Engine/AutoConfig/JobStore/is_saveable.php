<?php

return [
	'a final succeeded job with a kept setting is saveable' => [
		'config'   => [ 'saved' => [ [ 'id' => 'CONFIG--01HZX0000000000000000000AA', 'state' => 'final', 'service_state' => 'succeeded', 'saved' => false, 'started' => 1000, 'settings' => [ [ 'option' => 'lazyload', 'status' => 'enabled' ] ] ] ] ],
		'expected' => true,
	],
	'enabled_unverified counts' => [
		'config'   => [ 'saved' => [ [ 'id' => 'CONFIG--01HZX0000000000000000000AA', 'state' => 'final', 'service_state' => 'succeeded', 'saved' => false, 'started' => 1000, 'settings' => [ [ 'option' => 'minify_css', 'status' => 'enabled_unverified' ] ] ] ] ],
		'expected' => true,
	],
	'no stored job' => [
		'config'   => [ 'saved' => [] ],
		'expected' => false,
	],
	'unknown id' => [
		'config'   => [ 'saved' => [ [ 'id' => 'CONFIG--01HZX0000000000000000000AA', 'state' => 'final', 'service_state' => 'succeeded', 'saved' => false, 'started' => 1000, 'settings' => [ [ 'option' => 'lazyload', 'status' => 'enabled' ] ] ] ], 'id' => 'CONFIG--01HZX0000000000000000000BB' ],
		'expected' => false,
	],
	'not the last job' => [
		'config'   => [ 'saved' => [ [ 'id' => 'CONFIG--01HZX0000000000000000000AA', 'state' => 'final', 'service_state' => 'succeeded', 'saved' => false, 'started' => 1000, 'settings' => [ [ 'option' => 'lazyload', 'status' => 'enabled' ] ] ], [ 'id' => 'CONFIG--01HZX0000000000000000000BB', 'state' => 'final', 'service_state' => 'succeeded', 'saved' => false, 'started' => 1000, 'settings' => [ [ 'option' => 'lazyload', 'status' => 'enabled' ] ] ] ] ],
		'expected' => false,
	],
	'the last job is saveable' => [
		'config'   => [ 'saved' => [ [ 'id' => 'CONFIG--01HZX0000000000000000000BB', 'state' => 'final', 'service_state' => 'succeeded', 'saved' => false, 'started' => 1000, 'settings' => [ [ 'option' => 'lazyload', 'status' => 'enabled' ] ] ], [ 'id' => 'CONFIG--01HZX0000000000000000000AA', 'state' => 'final', 'service_state' => 'succeeded', 'saved' => false, 'started' => 1000, 'settings' => [ [ 'option' => 'lazyload', 'status' => 'enabled' ] ] ] ] ],
		'expected' => true,
	],
	'active job' => [
		'config'   => [ 'saved' => [ [ 'id' => 'CONFIG--01HZX0000000000000000000AA', 'state' => 'running', 'service_state' => 'running', 'saved' => false, 'started' => 1000, 'settings' => [ [ 'option' => 'lazyload', 'status' => 'enabled' ] ] ] ] ],
		'expected' => false,
	],
	'abandoned job' => [
		'config'   => [ 'saved' => [ [ 'id' => 'CONFIG--01HZX0000000000000000000AA', 'state' => 'abandoned', 'service_state' => 'succeeded', 'saved' => false, 'started' => 1000, 'settings' => [ [ 'option' => 'lazyload', 'status' => 'enabled' ] ] ] ] ],
		'expected' => false,
	],
	'cancelled job' => [
		'config'   => [ 'saved' => [ [ 'id' => 'CONFIG--01HZX0000000000000000000AA', 'state' => 'final', 'service_state' => 'cancelled', 'saved' => false, 'started' => 1000, 'settings' => [ [ 'option' => 'lazyload', 'status' => 'enabled' ] ] ] ] ],
		'expected' => false,
	],
	'failed job (could not test)' => [
		'config'   => [ 'saved' => [ [ 'id' => 'CONFIG--01HZX0000000000000000000AA', 'state' => 'final', 'service_state' => 'failed', 'saved' => false, 'started' => 1000, 'settings' => [ [ 'option' => 'lazyload', 'status' => 'enabled' ] ] ] ] ],
		'expected' => false,
	],
	'already saved' => [
		'config'   => [ 'saved' => [ [ 'id' => 'CONFIG--01HZX0000000000000000000AA', 'state' => 'final', 'service_state' => 'succeeded', 'saved' => true, 'started' => 1000, 'settings' => [ [ 'option' => 'lazyload', 'status' => 'enabled' ] ] ] ] ],
		'expected' => false,
	],
	'no rows' => [
		'config'   => [ 'saved' => [ [ 'id' => 'CONFIG--01HZX0000000000000000000AA', 'state' => 'final', 'service_state' => 'succeeded', 'saved' => false, 'started' => 1000, 'settings' => [] ] ] ],
		'expected' => false,
	],
	'only disabled and could_not_verify rows' => [
		'config'   => [ 'saved' => [ [ 'id' => 'CONFIG--01HZX0000000000000000000AA', 'state' => 'final', 'service_state' => 'succeeded', 'saved' => false, 'started' => 1000, 'settings' => [ [ 'option' => 'lazyload', 'status' => 'disabled' ], [ 'option' => 'minify_js', 'status' => 'could_not_verify' ] ] ] ] ],
		'expected' => false,
	],
	'only an option outside the allow-list' => [
		'config'   => [ 'saved' => [ [ 'id' => 'CONFIG--01HZX0000000000000000000AA', 'state' => 'final', 'service_state' => 'succeeded', 'saved' => false, 'started' => 1000, 'settings' => [ [ 'option' => 'consumer_key', 'status' => 'enabled' ], [ 'option' => 'delay_js', 'status' => 'enabled' ] ] ] ] ],
		'expected' => false,
	],
];
