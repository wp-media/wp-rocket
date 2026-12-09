<?php

return [
	'testShouldReturnFalseWithoutApplicationPassword' => [
		'config'   => [
			'uuid'          => null,
			'user_id'       => 1,
			'product'       => 'wpr-ai-auto-config',
			'looks_up_uuid' => false,
		],
		'expected' => false,
	],
	'testShouldReturnFalseWithoutUser'                => [
		'config'   => [
			'uuid'          => 'a1b2c3d4-0000-4000-8000-000000000001',
			'user_id'       => 0,
			'product'       => 'wpr-ai-auto-config',
			'looks_up_uuid' => false,
		],
		'expected' => false,
	],
	'testShouldReturnFalseForAnotherProduct'          => [
		'config'   => [
			'uuid'          => 'a1b2c3d4-0000-4000-8000-000000000002',
			'user_id'       => 1,
			'product'       => 'wpr-support-agent',
			'looks_up_uuid' => true,
		],
		'expected' => false,
	],
	'testShouldReturnFalseForAnUntrackedPassword'     => [
		'config'   => [
			'uuid'          => 'a1b2c3d4-0000-4000-8000-000000000003',
			'user_id'       => 1,
			'product'       => null,
			'looks_up_uuid' => true,
		],
		'expected' => false,
	],
	'testShouldReturnTrueForTheAutoConfigProduct'     => [
		'config'   => [
			'uuid'          => 'a1b2c3d4-0000-4000-8000-000000000004',
			'user_id'       => 7,
			'product'       => 'wpr-ai-auto-config',
			'looks_up_uuid' => true,
		],
		'expected' => true,
	],
];
