<?php

// A kept job with the given state and restore flags of its summary (null for no summary).
$job = function ( string $state, ?bool $verified, ?bool $full, string $plugin_restored = '' ): array {
	return [
		'id'              => 'CONFIG--01HZX0000000000000000000AA',
		'state'           => $state,
		'error'           => 'job_timeout',
		'summary'         => null === $verified ? null : [
			'outcome'          => 'failed',
			'restore_verified' => $verified,
			'restore_full'     => $full,
		],
		'plugin_restored' => $plugin_restored,
	];
};

return [
	'testAFinalJobWithAVerifiedFullRestoreShouldBeProven' => [
		'config'   => [ 'job' => $job( 'final', true, true ) ],
		'expected' => true,
	],
	'testAFinalJobVerifiedWithoutTheFullModeShouldNotBeProven' => [
		'config'   => [ 'job' => $job( 'final', true, false ) ],
		'expected' => false,
	],
	'testATimedOutJobWhoseRestoreWasNotVerifiedShouldNotBeProven' => [
		'config'   => [ 'job' => $job( 'final', false, true ) ],
		'expected' => false,
	],
	'testAFinalJobWithoutSummaryShouldNotBeProven' => [
		'config'   => [ 'job' => $job( 'final', null, null ) ],
		'expected' => false,
	],
	'testAnActiveJobShouldNotBeProvenEvenWithTheFlags' => [
		'config'   => [ 'job' => $job( 'running', true, true ) ],
		'expected' => false,
	],
	'testAnAbandonedJobShouldNotBeProvenByTheFlags' => [
		'config'   => [ 'job' => $job( 'abandoned', true, true ) ],
		'expected' => false,
	],
	'testAJobThePluginRestoredShouldBeProven' => [
		'config'   => [ 'job' => $job( 'abandoned', null, null, 'full' ) ],
		'expected' => true,
	],
	'testAJobThePluginPartlyRestoredShouldBeProven' => [
		'config'   => [ 'job' => $job( 'final', false, false, 'partial' ) ],
		'expected' => true,
	],
	'testAnUnknownPluginRestoredValueShouldNotProveIt' => [
		'config'   => [ 'job' => $job( 'final', false, false, 'yes' ) ],
		'expected' => false,
	],
	'testAJobWithoutTheFieldsShouldNotBeProven' => [
		'config'   => [ 'job' => [ 'state' => 'final' ] ],
		'expected' => false,
	],
];
