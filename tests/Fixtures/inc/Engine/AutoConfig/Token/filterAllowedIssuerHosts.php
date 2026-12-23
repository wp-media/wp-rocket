<?php

return [
	'otherProductIsUntouched'       => [
		'config'   => [
			'hosts'   => [ 'other.com' ],
			'product' => 'wprocket',
			'issuer'  => 'https://staging.wp-rocket.me/x',
		],
		'expected' => [ 'hosts' => [ 'other.com' ] ],
	],
	'defaultIsWpRocketMeOnly'       => [
		'config'   => [
			'hosts'   => [],
			'product' => 'wprocket-ai-config',
		],
		'expected' => [ 'hosts' => [ 'wp-rocket.me' ] ],
	],
	'incomingHostsAreReplaced'      => [
		'config'   => [
			'hosts'   => [ 'evil.example.org' ],
			'product' => 'wprocket-ai-config',
		],
		'expected' => [ 'hosts' => [ 'wp-rocket.me' ] ],
	],
	'subdomainConstantIsAdded'      => [
		'config'   => [
			'hosts'   => [],
			'product' => 'wprocket-ai-config',
			'issuer'  => 'https://STAGING.wp-rocket.me/wp-json/grnd/v1/configurator/token',
		],
		'expected' => [ 'hosts' => [ 'wp-rocket.me', 'staging.wp-rocket.me' ] ],
	],
	'otherDomainConstantIsNotAdded' => [
		'config'   => [
			'hosts'   => [],
			'product' => 'wprocket-ai-config',
			'issuer'  => 'https://localhost/wp-json/grnd/v1/configurator/token',
		],
		'expected' => [ 'hosts' => [ 'wp-rocket.me' ] ],
	],
	'lookalikeSuffixIsNotAdded'     => [
		'config'   => [
			'hosts'   => [],
			'product' => 'wprocket-ai-config',
			'issuer'  => 'https://evilwp-rocket.me/token',
		],
		'expected' => [ 'hosts' => [ 'wp-rocket.me' ] ],
	],
];
