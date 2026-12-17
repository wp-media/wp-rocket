<?php

return [
	'testShouldRefuseACookieAuthenticatedAdmin'      => [
		'config'   => [
			'role'               => 'administrator',
			'product'            => 'wpr-ai-auto-config',
			'uuid'               => 'a1b2c3d4-0000-4000-8000-000000000011',
			'authenticated_uuid' => false,
		],
		'expected' => [ 'allowed' => false ],
	],
	'testShouldRefuseTheSupportAgentPassword'         => [
		'config'   => [
			'role'               => 'administrator',
			'product'            => 'wpr-support-agent',
			'uuid'               => 'a1b2c3d4-0000-4000-8000-000000000012',
			'authenticated_uuid' => true,
		],
		'expected' => [ 'allowed' => false ],
	],
	'testShouldRefuseAnUntrackedPassword'             => [
		'config'   => [
			'role'               => 'administrator',
			'product'            => null,
			'uuid'               => 'a1b2c3d4-0000-4000-8000-000000000013',
			'authenticated_uuid' => true,
		],
		'expected' => [ 'allowed' => false ],
	],
	'testShouldRefuseAUserWithoutTheCapability'       => [
		'config'   => [
			'role'               => 'subscriber',
			'product'            => 'wpr-ai-auto-config',
			'uuid'               => 'a1b2c3d4-0000-4000-8000-000000000014',
			'authenticated_uuid' => true,
		],
		'expected' => [ 'allowed' => false ],
	],
	'testShouldAllowTheAutoConfigPasswordOfAnAdmin'   => [
		'config'   => [
			'role'               => 'administrator',
			'product'            => 'wpr-ai-auto-config',
			'uuid'               => 'a1b2c3d4-0000-4000-8000-000000000015',
			'authenticated_uuid' => true,
		],
		'expected' => [ 'allowed' => true ],
	],
];
