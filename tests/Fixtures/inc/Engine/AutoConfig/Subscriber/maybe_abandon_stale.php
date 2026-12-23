<?php

return [
	'testTheSettingsPageCleanUpShouldNeedTheCapability'     => [
		'config'   => [ 'capable' => false ],
		'expected' => [ 'calls' => 0, 'redirected' => false ],
	],
	'testTheSettingsPageCleanUpShouldRunForAnAdministrator' => [
		'config'   => [ 'capable' => true ],
		'expected' => [ 'calls' => 1, 'redirected' => false ],
	],
	'testARestoreThatChangedTheRowShouldReloadThePageOnce'  => [
		'config'   => [ 'capable' => true, 'changed' => true ],
		'expected' => [ 'calls' => 1, 'redirected' => true ],
	],
	'testAPostShouldNeverBeRedirected'                      => [
		'config'   => [ 'capable' => true, 'changed' => true, 'method' => 'POST' ],
		'expected' => [ 'calls' => 1, 'redirected' => false ],
	],
	'testWpCliShouldNeverBeRedirected'                      => [
		'config'   => [ 'capable' => true, 'changed' => true, 'wp_cli' => true ],
		'expected' => [ 'calls' => 1, 'redirected' => false ],
	],
	'testSentHeadersShouldPreventTheRedirect'               => [
		'config'   => [ 'capable' => true, 'changed' => true, 'sent' => true ],
		'expected' => [ 'calls' => 1, 'redirected' => false ],
	],
];
