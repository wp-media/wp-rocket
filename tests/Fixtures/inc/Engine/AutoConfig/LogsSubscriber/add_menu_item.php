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
			'navigation' => $navigation,
		],
		'expected' => $navigation,
	],
];
