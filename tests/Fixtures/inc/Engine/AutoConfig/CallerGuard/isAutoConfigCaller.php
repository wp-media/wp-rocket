<?php

return [
	'testShouldReturnFalseWithoutApplicationPassword' => [
		'config'   => [
			'uuid'        => null,
			'user_id'     => 1,
			'owns'        => false,
			'asks_to_own' => false,
		],
		'expected' => false,
	],
	'testShouldReturnFalseWithoutUser'                => [
		'config'   => [
			'uuid'        => 'a1b2c3d4-0000-4000-8000-000000000001',
			'user_id'     => 0,
			'owns'        => false,
			'asks_to_own' => false,
		],
		'expected' => false,
	],
	'testShouldReturnFalseForAPasswordThatIsNotOurs'  => [
		'config'   => [
			'uuid'        => 'a1b2c3d4-0000-4000-8000-000000000002',
			'user_id'     => 1,
			'owns'        => false,
			'asks_to_own' => true,
		],
		'expected' => false,
	],
	'testShouldReturnTrueForTheAutoConfigPassword'    => [
		'config'   => [
			'uuid'        => 'a1b2c3d4-0000-4000-8000-000000000004',
			'user_id'     => 7,
			'owns'        => true,
			'asks_to_own' => true,
		],
		'expected' => true,
	],
];
