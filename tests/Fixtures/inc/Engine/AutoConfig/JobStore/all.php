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
				'id'            => 'CONFIG--01HZX0000000000000000000AA',
				'user_id'       => 7,
				'service_url'   => 'https://service.example.com',
				'started'       => 1000,
				'state'         => 'running',
				'service_state' => '',
				'step'          => '',
				'ui_steps'      => [
					1 => 'pending',
					2 => 'pending',
					3 => 'pending',
					4 => 'pending',
				],
				'error'         => '',
				'summary'       => null,
				'settings'      => [],
				'targets'       => [],
				'saved'           => false,
				'plugin_restored' => '',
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
				'id'            => 'CONFIG--01HZX0000000000000000000AA',
				'user_id'       => 0,
				'service_url'   => '',
				'started'       => 0,
				'state'         => 'running',
				'service_state' => '',
				'step'          => '',
				'ui_steps'      => [
					1 => 'pending',
					2 => 'pending',
					3 => 'pending',
					4 => 'pending',
				],
				'error'         => '',
				'summary'       => null,
				'settings'      => [],
				'targets'       => [ [ 'id' => 'home', 'url' => 'https://site.example.com/' ] ],
				'saved'           => false,
				'plugin_restored' => '',
			],
		],
	],
	'testShouldKeepOnlyAKnownPluginRestoredValue' => [
		'config'   => [
			'saved' => [
				[
					'id'              => 'CONFIG--01HZX0000000000000000000AA',
					'state'           => 'abandoned',
					'plugin_restored' => 'partial',
				],
				[
					'id'              => 'CONFIG--01HZX0000000000000000000BB',
					'state'           => 'abandoned',
					'plugin_restored' => 'yes',
				],
			],
		],
		'expected' => [
			[
				'id'              => 'CONFIG--01HZX0000000000000000000AA',
				'user_id'         => 0,
				'service_url'     => '',
				'started'         => 0,
				'state'           => 'abandoned',
				'service_state'   => '',
				'step'            => '',
				'ui_steps'        => [
					1 => 'pending',
					2 => 'pending',
					3 => 'pending',
					4 => 'pending',
				],
				'error'           => '',
				'summary'         => null,
				'settings'        => [],
				'targets'         => [],
				'saved'           => false,
				'plugin_restored' => 'partial',
			],
			[
				'id'              => 'CONFIG--01HZX0000000000000000000BB',
				'user_id'         => 0,
				'service_url'     => '',
				'started'         => 0,
				'state'           => 'abandoned',
				'service_state'   => '',
				'step'            => '',
				'ui_steps'        => [
					1 => 'pending',
					2 => 'pending',
					3 => 'pending',
					4 => 'pending',
				],
				'error'           => '',
				'summary'         => null,
				'settings'        => [],
				'targets'         => [],
				'saved'           => false,
				'plugin_restored' => '',
			],
		],
	],
];
