<?php

return [
	'testShouldSurviveAnOptionThatIsNotAnArray' => [
		'config'   => [ 'saved' => 'garbage' ],
		'expected' => [],
	],
	'testShouldReadARecordWithoutTargetsAsAnEmptyList' => [
		'config'   => [
			'saved' => [
				[
					'id'          => 'CONFIG--01HZX0000000000000000000AA',
					'user_id'     => 7,
					'service_url' => 'https://service.example.com',
					'started'     => 1000,
					'state'       => 'running',
					'step'        => '',
					'error'       => '',
					'summary'     => null,
				],
			],
		],
		'expected' => [
			[
				'id'          => 'CONFIG--01HZX0000000000000000000AA',
				'user_id'     => 7,
				'service_url' => 'https://service.example.com',
				'started'     => 1000,
				'state'       => 'running',
				'step'        => '',
				'error'       => '',
				'summary'     => null,
				'targets'     => [],
			],
		],
	],
	'testShouldReadTheTargetsOfARecord' => [
		'config'   => [
			'saved' => [
				[
					'id'      => 'CONFIG--01HZX0000000000000000000AA',
					'state'   => 'running',
					'targets' => [
						[ 'id' => 'home', 'url' => 'https://site.example.com/' ],
						[ 'id' => 'bad id', 'url' => 'https://site.example.com/x/' ],
					],
				],
			],
		],
		'expected' => [
			[
				'id'          => 'CONFIG--01HZX0000000000000000000AA',
				'user_id'     => 0,
				'service_url' => '',
				'started'     => 0,
				'state'       => 'running',
				'step'        => '',
				'error'       => '',
				'summary'     => null,
				'targets'     => [ [ 'id' => 'home', 'url' => 'https://site.example.com/' ] ],
			],
		],
	],
];
