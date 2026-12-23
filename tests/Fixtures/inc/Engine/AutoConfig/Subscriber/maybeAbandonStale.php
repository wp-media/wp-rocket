<?php

return [
	'testOpeningTheSettingsPageWithoutAnActiveJobShouldTakeNoLockAndWriteNothing' => [
		'config'   => [ 'age' => null, 'capable' => true ],
		'expected' => [ 'state' => null, 'written' => false ],
	],
	'testOpeningTheSettingsPageShouldAbandonAJobOlderThanAnHour'                  => [
		'config'   => [ 'age' => 7200, 'capable' => true ],
		'expected' => [ 'state' => 'abandoned', 'written' => true ],
	],
	'testOpeningTheSettingsPageShouldLeaveAYoungJobAlone'                         => [
		'config'   => [ 'age' => 600, 'capable' => true ],
		'expected' => [ 'state' => 'running', 'written' => true ],
	],
	'testOpeningTheSettingsPageWithoutTheCapabilityShouldLeaveAnOldJobAlone'      => [
		'config'   => [ 'age' => 7200, 'capable' => false ],
		'expected' => [ 'state' => 'running', 'written' => true ],
	],
	'testOpeningTheSettingsPageShouldPutBackTheSettingsOfAnAbandonedJob'          => [
		'config'   => [
			'age'      => 7200,
			'capable'  => true,
			'settings' => [ 'lazyload' => 1 ],
			'copy'     => [ 'lazyload' => 0 ],
		],
		'expected' => [
			'state'     => 'abandoned',
			'written'   => true,
			'settings'  => [ 'lazyload' => 0 ],
			'copy_kept' => false,
		],
	],
	'testOpeningTheSettingsPageShouldNotPutBackTheSettingsOfAYoungJob'            => [
		'config'   => [
			'age'      => 600,
			'capable'  => true,
			'settings' => [ 'lazyload' => 1 ],
			'copy'     => [ 'lazyload' => 0 ],
		],
		'expected' => [
			'state'     => 'running',
			'written'   => true,
			'settings'  => [ 'lazyload' => 1 ],
			'copy_kept' => true,
		],
	],
];
