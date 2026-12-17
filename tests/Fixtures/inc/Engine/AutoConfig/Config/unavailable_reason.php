<?php

return [
	'multisite not network-wide' => [
		'config'   => [
			'url'            => 'https://service.example.com',
			'library_reason' => 'multisite',
			'has_adapter'    => true,
		],
		'expected' => 'network-activated',
	],
	'no https' => [
		'config'   => [
			'url'            => 'https://service.example.com',
			'library_reason' => 'https',
			'has_adapter'    => true,
		],
		'expected' => 'requires HTTPS',
	],
	'app passwords disabled' => [
		'config'   => [
			'url'            => 'https://service.example.com',
			'library_reason' => 'disabled',
			'has_adapter'    => true,
		],
		'expected' => 'disabled',
	],
	'no mcp adapter' => [
		'config'   => [
			'url'            => 'https://service.example.com',
			'library_reason' => '',
			'has_adapter'    => false,
		],
		'expected' => 'MCP Adapter',
	],
	'licence not entitled' => [
		'config'   => [
			'url'            => 'https://service.example.com',
			'library_reason' => '',
			'has_adapter'    => true,
			'entitled'       => false,
		],
		'expected' => 'reseller',
	],
	'licence not entitled comes before the site checks' => [
		'config'   => [
			'url'            => 'https://service.example.com',
			'library_reason' => 'https',
			'has_adapter'    => false,
			'entitled'       => false,
		],
		'expected' => 'reseller',
	],
];
