<?php

// A kept final job with the given summary fields and settings rows.
$job = function ( array $summary, array $settings = [], array $fields = [] ): array {
	return array_merge(
		[
			'id'       => 'CONFIG--01HZX0000000000000000000AA',
			'state'    => 'final',
			'summary'  => array_merge(
				[
					'outcome'          => 'succeeded',
					'restore_verified' => false,
					'restore_full'     => false,
					'enabled'          => 0,
					'disabled'         => 0,
					'failure_reason'   => '',
				],
				$summary
			),
			'settings' => $settings,
		],
		$fields
	);
};

$rows = [
	[ 'option' => 'lazyload', 'status' => 'enabled' ],
	[ 'option' => 'minify_css', 'status' => 'enabled_unverified' ],
	[ 'option' => 'image_dimensions', 'status' => 'disabled' ],
	[ 'option' => 'remove_unused_css', 'status' => 'enabled' ],
	[ 'option' => 'delay_js', 'status' => 'could_not_verify' ],
];

return [
	'testShouldShowTheFailureReasonAndThatTheSiteWasNotRestored' => [
		'config'   => [
			'job' => $job(
				[
					'outcome'          => 'failed',
					'restore_verified' => false,
					'failure_reason'   => 'timeout',
				]
			),
		],
		'expected' => 'Outcome: failed. Site restored: No. Enabled: 0, disabled: 0. Reason: timeout',
	],
	'testAVerifiedFullRestoreShouldSayTheSiteWasRestored' => [
		'config'   => [
			'job' => $job(
				[
					'restore_verified' => true,
					'restore_full'     => true,
				]
			),
		],
		'expected' => 'Outcome: succeeded. Site restored: Yes. Enabled: 0, disabled: 0.',
	],
	'testAVerifiedRestoreWithoutTheFullModeShouldSayTheSiteWasNotRestored' => [
		'config'   => [ 'job' => $job( [ 'restore_verified' => true ] ) ],
		'expected' => 'Outcome: succeeded. Site restored: No. Enabled: 0, disabled: 0.',
	],
	'testARestoreByThePluginShouldSayTheSiteWasRestored' => [
		'config'   => [ 'job' => $job( [], [], [ 'state' => 'abandoned', 'plugin_restored' => 'partial' ] ) ],
		'expected' => 'Outcome: succeeded. Site restored: Yes. Enabled: 0, disabled: 0.',
	],
	'testEnabledShouldCountOnlyTheSettingsSaveCanApply' => [
		'config'   => [
			'job' => $job(
				[
					'enabled'  => 3,
					'disabled' => 1,
				],
				$rows
			),
		],
		'expected' => 'Outcome: succeeded. Site restored: No. Enabled: 2, disabled: 1.',
	],
	'testAJobWithoutSettingsShouldKeepTheSummaryCount' => [
		'config'   => [ 'job' => $job( [ 'enabled' => 3 ] ) ],
		'expected' => 'Outcome: succeeded. Site restored: No. Enabled: 3, disabled: 0.',
	],
	'testAJobWithoutResultShouldHaveNoSummary' => [
		'config'   => [ 'job' => [ 'state' => 'running', 'summary' => null ] ],
		'expected' => '',
	],
];
