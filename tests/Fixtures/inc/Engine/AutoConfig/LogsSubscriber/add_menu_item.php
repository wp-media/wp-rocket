<?php

$navigation = [
	'tools'  => [
		'id'    => 'tools',
		'title' => 'Tools',
	],
	'addons' => [
		'id'    => 'addons',
		'title' => 'Add-ons',
	],
];

return [
	'testShouldAddLogsToTheToolsGroupForAUserWhoCanManageTheOptions' => [
		'config'   => [
			'capable'    => true,
			'valid_key'  => true,
			'navigation' => $navigation,
		],
		'expected' => array_merge(
			$navigation,
			[
				'logs' => [
					'id'               => 'logs',
					'title'            => 'Logs',
					'menu_description' => 'History of your tests',
					'group'            => 'tools',
				],
			]
		),
	],
	'testShouldReturnTheNavigationUntouchedForOtherUsers' => [
		'config'   => [
			'capable'    => false,
			'valid_key'  => true,
			'navigation' => $navigation,
		],
		'expected' => $navigation,
	],
	'testShouldReturnTheNavigationUntouchedWithoutAValidLicense' => [
		'config'   => [
			'capable'    => true,
			'valid_key'  => false,
			'navigation' => $navigation,
		],
		'expected' => $navigation,
	],
];
