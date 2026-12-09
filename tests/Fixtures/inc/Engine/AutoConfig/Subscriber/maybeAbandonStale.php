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
];
