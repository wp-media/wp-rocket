<?php

return [
	'testShouldRenderTheBlockForAUserWhoCanManageTheOptions' => [
		'config'   => [
			'capable' => true,
			'calls'   => 1,
		],
		'expected' => [
			'checks'  => 1,
			'renders' => 1,
		],
	],
	'testShouldRenderNothingForOtherUsers' => [
		'config'   => [
			'capable' => false,
			'calls'   => 1,
		],
		'expected' => [
			'checks'  => 1,
			'renders' => 0,
		],
	],
	'testShouldRenderOnceWhenBothHooksFire' => [
		'config'   => [
			'capable' => true,
			'calls'   => 2,
		],
		'expected' => [
			'checks'  => 1,
			'renders' => 1,
		],
	],
];
