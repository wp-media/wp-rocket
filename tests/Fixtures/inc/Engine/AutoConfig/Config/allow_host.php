<?php

return [
	'testShouldAllowTheConfiguredHostOnly: the configured host' => [
		'config'   => [
			'url'      => 'https://Service.Example.com:8443',
			'external' => false,
			'host'     => 'service.example.com',
		],
		'expected' => true,
	],
	'testShouldAllowTheConfiguredHostOnly: another host' => [
		'config'   => [
			'url'      => 'https://Service.Example.com:8443',
			'external' => false,
			'host'     => 'other.example.com',
		],
		'expected' => false,
	],
	'testShouldAllowTheConfiguredHostOnly: already external' => [
		'config'   => [
			'url'      => 'https://Service.Example.com:8443',
			'external' => true,
			'host'     => 'other.example.com',
		],
		'expected' => true,
	],
	'testShouldAllowNoHostWhenTheAddressIsInvalid' => [
		'config'   => [
			'url'      => 'http://service.example.com',
			'external' => false,
			'host'     => 'service.example.com',
		],
		'expected' => false,
	],
];
