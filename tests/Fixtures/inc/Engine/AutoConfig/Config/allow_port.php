<?php

return [
	'testShouldAddTheConfiguredPortOnce: port missing' => [
		'config'   => [
			'url'   => 'https://service.example.com:8443',
			'ports' => [ 80, 443, 8080 ],
		],
		'expected' => [ 80, 443, 8080, 8443 ],
	],
	'testShouldAddTheConfiguredPortOnce: port already there' => [
		'config'   => [
			'url'   => 'https://service.example.com:8443',
			'ports' => [ 80, 443, 8080, 8443 ],
		],
		'expected' => [ 80, 443, 8080, 8443 ],
	],
	'testShouldNotAddAPortWhenTheAddressHasNone' => [
		'config'   => [
			'url'   => 'https://service.example.com',
			'ports' => [ 80, 443, 8080 ],
		],
		'expected' => [ 80, 443, 8080 ],
	],
	'testShouldAddNoPortWhenTheOverrideIsInvalid' => [
		'config'   => [
			'url'   => 'http://service.example.com:8443',
			'ports' => [ 80, 443, 8080 ],
		],
		'expected' => [ 80, 443, 8080 ],
	],
];
