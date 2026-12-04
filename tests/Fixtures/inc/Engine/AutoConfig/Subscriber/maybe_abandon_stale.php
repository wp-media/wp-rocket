<?php

return [
	'testTheSettingsPageCleanUpShouldNeedTheCapability'     => [
		'config'   => [ 'capable' => false ],
		'expected' => [ 'calls' => 0 ],
	],
	'testTheSettingsPageCleanUpShouldRunForAnAdministrator' => [
		'config'   => [ 'capable' => true ],
		'expected' => [ 'calls' => 1 ],
	],
];
