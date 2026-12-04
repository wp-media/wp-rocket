<?php

return [
	'testMintShouldProvisionUnderItsProduct' => [
		'config'   => [
			'injected'  => false,
			'label'     => 'My label',
			'provision' => 'secret-value',
		],
		'expected' => [
			'label' => 'My label',
			'error' => false,
		],
	],
	'testMintShouldUseTheInjectedManager' => [
		'config'   => [
			'injected'  => true,
			'label'     => 'Label',
			'provision' => 'injected-secret',
		],
		'expected' => [
			'label' => 'Label',
			'error' => false,
		],
	],
	'testMintShouldReturnTheLibraryError' => [
		'config'   => [
			'injected'  => false,
			'label'     => '',
			'provision' => null,
		],
		'expected' => [
			'label' => 'WP Rocket auto-config test',
			'error' => true,
		],
	],
];
