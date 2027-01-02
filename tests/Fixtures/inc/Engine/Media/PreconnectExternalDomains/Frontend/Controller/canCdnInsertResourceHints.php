<?php

return [
	'testShouldReturnStatusWhenNoRow'                    => [
		'config'   => [
			'row' => null,
		],
		'expected' => true,
	],
	'testShouldReturnFalseWhenRowHasAValidOrigin'        => [
		'config'   => [
			'row' => [
				'status'  => 'completed',
				'domains' => json_encode( [ 'https://fonts.example.com' ] ),
			],
		],
		'expected' => false,
	],
	'testShouldReturnStatusWhenRowHasOnlyInvalidEntries' => [
		'config'   => [
			'row' => [
				'status'  => 'completed',
				'domains' => json_encode( [ 'https://fonts.example.com/css?family=x', 'javascript:alert(1)', 'not a url' ] ),
			],
		],
		'expected' => true,
	],
	'testShouldReturnFalseWhenRowHasAnInvalidAndAValidEntry' => [
		'config'   => [
			'row' => [
				'status'  => 'completed',
				'domains' => json_encode( [ 'not a url', 'https://cdn.example.net' ] ),
			],
		],
		'expected' => false,
	],
	'testShouldReturnStatusWhenRowHasOnlyDisallowedOrigins' => [
		'config'   => [
			'row'        => [
				'status'  => 'completed',
				'domains' => json_encode( [ 'https://tracker.example.net' ] ),
			],
			'disallowed' => [ 'https://tracker.example.net' ],
		],
		'expected' => true,
	],
	'testShouldReturnFalseWhenRowHasADisallowedAndAnAllowed' => [
		'config'   => [
			'row'        => [
				'status'  => 'completed',
				'domains' => json_encode( [ 'https://tracker.example.net', 'https://cdn.example.net' ] ),
			],
			'disallowed' => [ 'https://tracker.example.net' ],
		],
		'expected' => false,
	],
];
