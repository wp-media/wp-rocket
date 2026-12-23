<?php

$default_labels = [
	'lazyload'            => 'LazyLoad for images',
	'lazyload_iframes'    => 'LazyLoad for iframes and videos',
	'lazyload_youtube'    => 'Replace YouTube iframe with preview image',
	'lazyload_css_bg_img' => 'LazyLoad for CSS background images',
	'image_dimensions'    => 'Add missing image dimensions',
	'host_fonts_locally'  => 'Self-host Google Fonts',
	'auto_preload_fonts'  => 'Preload fonts',
	'defer_all_js'        => 'Load JavaScript deferred',
	'delay_js'            => 'Delay JavaScript execution',
	'remove_unused_css'   => 'Remove Unused CSS',
	'minify_css'          => 'Minify CSS files',
	'minify_js'           => 'Minify JavaScript files',
];

$log_url = 'wp-rocket/v1/auto-config/jobs/CONFIG--01HZX0000000000000000000AA/log?_wpnonce=nonce';

return [
	'testUnavailableShouldGiveTheReason' => [
		'config'   => [
			'available' => false,
			'reason'    => 'Needs HTTPS.',
		],
		'expected' => [
			'available'   => false,
			'unavailable' => [ 'Needs HTTPS.' ],
			'start_tip'   => '',
		],
	],
	'testUnavailableWithAnActiveTestShouldSayATestIsActive' => [
		'config'   => [
			'available' => false,
			'reason'    => 'Needs an active licence.',
			'active'    => [ 'id' => 'CONFIG--01HZX0000000000000000000AA', 'started' => 3600, 'user_id' => 7, 'state' => 'running' ],
		],
		'expected' => [
			'available'     => false,
			'unavailable'   => [ 'Needs an active licence.' ],
			'has_active'    => true,
			'pending_start' => '',
		],
	],
	'testUnavailableWithAPendingStartShouldNotSayToPressStart' => [
		'config'   => [
			'available' => false,
			'reason'    => 'Needs an active licence.',
			'active'    => [ 'id' => '', 'started' => 3600, 'user_id' => 7 ],
		],
		'expected' => [
			'has_active'             => true,
			'pending_start_contains' => 'Start is available again at 02:00',
		],
	],
	'testWithoutAnActiveTestShouldSayNoneIsActive' => [
		'config'   => [
			'available' => false,
			'reason'    => 'Needs HTTPS.',
		],
		'expected' => [ 'has_active' => false ],
	],
	'testUnavailableShouldListNothingWhenThereIsNoReason' => [
		'config'   => [
			'available' => false,
			'reason'    => '',
		],
		'expected' => [
			'available'   => false,
			'unavailable' => [],
		],
	],
	'testAvailableShouldNameTheOptionsAndGiveTheConsentAndTheDurations' => [
		'config'   => [
			'available'       => true,
			'consent'         => true,
			'recommendations' => [
				'status'          => 'completed',
				'recommendations' => [
					[
						'option_slug' => 'minify_css',
						'title'       => 'Minify CSS',
					],
					[
						'option_slug' => 'cache_webp',
						'title'       => 'Serve WebP images',
					],
					[ 'option_slug' => 'lazyload' ],
				],
			],
		],
		'expected' => [
			'available'   => true,
			'unavailable' => [],
			'consent'     => true,
			'labels'      => array_merge( $default_labels, [ 'cache_webp' => 'Serve WebP images' ] ),
			'coming_soon' => [ 'delay_js', 'remove_unused_css' ],
			'added'       => [],
			'excluded'    => [ 'optimize_css_delivery', 'delay_js_execution_safe_mode', 'minify_concatenate_js', 'plugin_imagify', 'plugin_rocketcdn', 'delay_js', 'remove_unused_css' ],
			'start_tip'   => '',
			'durations'   => [
				1 => '~2 min',
				2 => '~6 min',
				3 => '~4 min',
			],
			'active_job'  => null,
			'saved'       => false,
		],
	],
	'testOnlyTheComingSoonOptionsLeftByTheFilterShouldBeListed' => [
		'config'   => [
			'available'       => true,
			'coming_soon'     => [ 'delay_js' ],
			'recommendations' => false,
			'status'          => 'failed',
		],
		'expected' => [
			'coming_soon' => [ 'delay_js' ],
			'excluded'    => [ 'optimize_css_delivery', 'delay_js_execution_safe_mode', 'minify_concatenate_js', 'plugin_imagify', 'plugin_rocketcdn', 'delay_js' ],
		],
	],
	'testEveryOptionTheComingSoonFilterLeavesShouldBeListed' => [
		'config'   => [
			'available'       => true,
			'coming_soon'     => [ 'delay_js', 'remove_unused_css', 'minify_js' ],
			'recommendations' => false,
			'status'          => 'failed',
		],
		'expected' => [
			'coming_soon' => [ 'delay_js', 'remove_unused_css', 'minify_js' ],
		],
	],
	'testAComingSoonOptionTheOptionsFilterAddsShouldBeTestedNotListedNorExcluded' => [
		'config'   => [
			'available'       => true,
			'options'         => [ 'lazyload', 'remove_unused_css' ],
			'recommendations' => [
				'status'          => 'completed',
				'recommendations' => [
					[ 'option_slug' => 'lazyload' ],
				],
			],
		],
		'expected' => [
			'coming_soon' => [ 'delay_js' ],
			'added'       => [ 'remove_unused_css' ],
			'excluded'    => [ 'optimize_css_delivery', 'delay_js_execution_safe_mode', 'minify_concatenate_js', 'plugin_imagify', 'plugin_rocketcdn', 'delay_js' ],
			'start_tip'   => '',
		],
	],
	'testAFilterThatOnlyNarrowsTheListShouldAddNothing' => [
		'config'   => [
			'available'       => true,
			'options'         => [ 'lazyload' ],
			'recommendations' => [
				'status'          => 'completed',
				'recommendations' => [
					[ 'option_slug' => 'lazyload' ],
					[ 'option_slug' => 'minify_css' ],
				],
			],
		],
		'expected' => [
			'coming_soon' => [ 'delay_js', 'remove_unused_css' ],
			'added'       => [],
			'excluded'    => [ 'optimize_css_delivery', 'delay_js_execution_safe_mode', 'minify_concatenate_js', 'plugin_imagify', 'plugin_rocketcdn', 'delay_js', 'remove_unused_css' ],
			'start_tip'   => '',
		],
	],
	'testAnOptionTheFilterAddsWithoutAnyRecommendationShouldBeAddedAndEnableStart' => [
		'config'   => [
			'available'       => true,
			'options'         => [ 'remove_unused_css' ],
			'recommendations' => false,
			'status'          => 'failed',
		],
		'expected' => [
			'added'     => [ 'remove_unused_css' ],
			'start_tip' => '',
		],
	],
	'testOnlyExcludedRecommendationsAndNoFilterShouldAddNothingAndSayNothingToTest' => [
		'config'   => [
			'available'       => true,
			'recommendations' => [
				'status'          => 'completed',
				'recommendations' => [
					[ 'option_slug' => 'delay_js' ],
				],
			],
		],
		'expected' => [
			'added'     => [],
			'start_tip' => 'There is no recommended setting to test right now. The test can start once Rocket Insights recommends one.',
		],
	],
	'testRemoveUnusedCssShouldBeListedWhenTheFilterRemovesDelayJs' => [
		'config'   => [
			'available'       => true,
			'coming_soon'     => [ 'remove_unused_css' ],
			'recommendations' => false,
			'status'          => 'failed',
		],
		'expected' => [
			'coming_soon' => [ 'remove_unused_css' ],
		],
	],
	'testWithoutRecommendationsShouldGiveTheDefaultNamesAndSayThereIsNothingToTest' => [
		'config'   => [
			'available'       => true,
			'recommendations' => false,
			'status'          => 'failed',
		],
		'expected' => [
			'labels'    => $default_labels,
			'start_tip' => 'There is no recommended setting to test right now. The test can start once Rocket Insights recommends one.',
		],
	],
	'testOnlyExcludedRecommendationsShouldSayThereIsNothingToTest' => [
		'config'   => [
			'available'       => true,
			'recommendations' => [
				'status'          => 'completed',
				'recommendations' => [
					[ 'option_slug' => 'delay_js' ],
					[ 'option_slug' => 'plugin_imagify' ],
				],
			],
		],
		'expected' => [
			'start_tip' => 'There is no recommended setting to test right now. The test can start once Rocket Insights recommends one.',
		],
	],
	'testLoadingRecommendationsShouldSayStartWaitsForThem' => [
		'config'   => [
			'available'       => true,
			'status'          => 'loading',
			'recommendations' => [
				'status'          => 'loading',
				'recommendations' => [],
			],
		],
		'expected' => [
			'start_tip' => 'We are analyzing your site to find its recommendations. You can start the test once they are ready.',
		],
	],
	'testShouldSayWhenStartIsAvailableAgainAfterATimedOutStart' => [
		'config'   => [
			'available' => true,
			'active'    => [ 'id' => '', 'started' => 3600 ],
		],
		'expected' => [
			'pending_start_contains' => 'Start is available again at 02:00',
			'active_job'             => null,
		],
	],
	'testShouldTellTheUserWhoStartedToPressStartAgainAfterATimedOutStart' => [
		'config'   => [
			'available' => true,
			'active'    => [ 'id' => '', 'started' => 3600, 'user_id' => 7 ],
		],
		'expected' => [ 'pending_start_contains' => 'Press Start again to find it: it does not start a second test. Otherwise, Start is available to other users again at 02:00' ],
	],
	'testShouldNotAnnounceATimedOutStartForAJobWithAServiceId' => [
		'config'   => [
			'available' => true,
			'active'    => [
				'id'      => 'CONFIG--01HZX0000000000000000000AA',
				'started' => 3600,
				'state'   => 'running',
			],
		],
		'expected' => [ 'pending_start' => '' ],
	],
	'testShouldShowTheRunningJob' => [
		'config'   => [
			'available' => true,
			'active'    => [
				'id'            => 'CONFIG--01HZX0000000000000000000AA',
				'started'       => 3600,
				'state'         => 'running',
				'service_state' => 'running',
				'error'         => '',
				'ui_steps'      => [ 1 => 'done', 2 => 'running', 3 => 'pending', 4 => 'pending' ],
				'settings'      => [],
				'saved'         => false,
				'summary'       => null,
			],
		],
		'expected' => [
			'active_job' => [
				'id'             => 'CONFIG--01HZX0000000000000000000AA',
				'state'          => 'running',
				'screen_state'    => 'running',
				'screen_message'  => 'The test is running.',
				'restore_message' => '',
				'ui_steps'        => [ 1 => 'done', 2 => 'running', 3 => 'pending', 4 => 'pending' ],
				'settings'        => [],
				'log_url'         => $log_url,
				'saveable'        => false,
			],
		],
	],
	'testShouldShowTheLastJobWhenItFinishedAndWasNotSaved' => [
		'config'   => [
			'available' => true,
			'saveable'  => true,
			'jobs'      => [
				[
					'id'            => 'CONFIG--01HZX0000000000000000000AA',
					'started'       => 1800,
					'state'         => 'FINAL',
					'service_state' => 'succeeded',
					'error'         => '',
					'ui_steps'      => [ 1 => 'done', 2 => 'done', 3 => 'skipped', 4 => 'done' ],
					'settings'      => [ [ 'option' => 'minify_css', 'status' => 'enabled' ] ],
					'saved'         => false,
					'summary'       => null,
				],
			],
		],
		'expected' => [
			'active_job' => [
				'id'              => 'CONFIG--01HZX0000000000000000000AA',
				'state'           => 'final',
				'screen_state'    => 'finished',
				'screen_message'  => 'The test is finished.',
				'restore_message' => 'We could not confirm your settings were put back after the test. Please check your WP Rocket settings.',
				'ui_steps'        => [ 1 => 'done', 2 => 'done', 3 => 'skipped', 4 => 'done' ],
				'settings'        => [ [ 'option' => 'minify_css', 'status' => 'enabled', 'toggleable' => true ] ],
				'log_url'         => $log_url,
				'saveable'        => true,
			],
		],
	],
	'testShouldNotShowTheLastJobOnceSaved' => [
		'config'   => [
			'available' => true,
			'jobs'      => [
				[
					'id'            => 'CONFIG--01HZX0000000000000000000AA',
					'started'       => 1800,
					'state'         => 'FINAL',
					'service_state' => 'succeeded',
					'saved'         => true,
					'summary'       => null,
				],
			],
		],
		'expected' => [
			'active_job' => null,
			'saved'      => true,
		],
	],
	'testShouldKeepAnUnprovenCancelledLastJobWithItsWarning' => [
		'config'   => [
			'available' => true,
			'jobs'      => [
				[
					'id'            => 'CONFIG--01HZX0000000000000000000AA',
					'started'       => 1800,
					'state'         => 'FINAL',
					'service_state' => 'cancelled',
					'error'         => '',
					'saved'         => false,
					'summary'       => null,
				],
			],
		],
		'expected' => [
			'active_job' => [
				'id'              => 'CONFIG--01HZX0000000000000000000AA',
				'state'           => 'final',
				'screen_state'    => 'cancelled',
				'screen_message'  => 'The test was cancelled.',
				'restore_message' => 'We could not confirm your settings were put back after the test. Please check your WP Rocket settings.',
				'ui_steps'        => [],
				'settings'        => [],
				'log_url'         => $log_url,
				'saveable'        => false,
			],
		],
	],
	'testShouldNotShowACancelledLastJobWhoseSettingsAreProvenBack' => [
		'config'   => [
			'available' => true,
			'jobs'      => [
				[
					'id'            => 'CONFIG--01HZX0000000000000000000AA',
					'started'       => 1800,
					'state'         => 'FINAL',
					'service_state' => 'cancelled',
					'error'         => '',
					'saved'         => false,
					'summary'       => [
						'outcome'          => 'cancelled',
						'restore_verified' => true,
						'restore_full'     => true,
					],
				],
			],
		],
		'expected' => [ 'active_job' => null ],
	],
	'testShouldKeepAFailedLastJobWithItsWarningWhateverItsError' => [
		'config'   => [
			'available' => true,
			'jobs'      => [
				[
					'id'            => 'CONFIG--01HZX0000000000000000000AA',
					'started'       => 1800,
					'state'         => 'FINAL',
					'service_state' => 'failed',
					'error'         => 'job_timeout',
					'ui_steps'      => [ 1 => 'done', 2 => 'done', 3 => 'done', 4 => 'pending' ],
					'settings'      => [],
					'saved'         => false,
					'summary'       => [
						'outcome'          => 'failed',
						'restore_verified' => false,
						'restore_full'     => false,
					],
				],
			],
		],
		'expected' => [
			'active_job' => [
				'id'              => 'CONFIG--01HZX0000000000000000000AA',
				'state'           => 'final',
				'screen_state'    => 'failed',
				'screen_message'  => 'The test could not be completed.',
				'restore_message' => 'We could not confirm your settings were put back after the test. Please check your WP Rocket settings.',
				'ui_steps'        => [ 1 => 'done', 2 => 'done', 3 => 'done', 4 => 'pending' ],
				'settings'        => [],
				'log_url'         => $log_url,
				'saveable'        => false,
			],
		],
	],
	'testShouldNotShowAFailedLastJobWhoseSettingsAreProvenBack' => [
		'config'   => [
			'available' => true,
			'jobs'      => [
				[
					'id'            => 'CONFIG--01HZX0000000000000000000AA',
					'started'       => 1800,
					'state'         => 'FINAL',
					'service_state' => 'failed',
					'error'         => 'finalize_failed',
					'saved'         => false,
					'summary'       => [
						'outcome'          => 'failed',
						'restore_verified' => true,
						'restore_full'     => true,
					],
				],
			],
		],
		'expected' => [ 'active_job' => null ],
	],
	'testShouldKeepAnAbandonedLastJobWithItsWarning' => [
		'config'   => [
			'available' => true,
			'jobs'      => [
				[
					'id'      => 'CONFIG--01HZX0000000000000000000AA',
					'started' => 1800,
					'state'   => 'ABANDONED',
					'error'   => '',
					'saved'   => false,
					'summary' => null,
				],
			],
		],
		'expected' => [
			'active_job' => [
				'id'              => 'CONFIG--01HZX0000000000000000000AA',
				'state'           => 'abandoned',
				'screen_state'    => 'failed',
				'screen_message'  => 'The test could not be completed.',
				'restore_message' => 'We could not confirm your settings were put back after the test. Please check your WP Rocket settings.',
				'ui_steps'        => [],
				'settings'        => [],
				'log_url'         => $log_url,
				'saveable'        => false,
			],
		],
	],
	'testShouldNotShowAnAbandonedLastJobThePluginRestored' => [
		'config'   => [
			'available' => true,
			'jobs'      => [
				[
					'id'              => 'CONFIG--01HZX0000000000000000000AA',
					'started'         => 1800,
					'state'           => 'ABANDONED',
					'error'           => '',
					'saved'           => false,
					'summary'         => null,
					'plugin_restored' => 'full',
				],
			],
		],
		'expected' => [ 'active_job' => null ],
	],
	'testShouldKeepAnAbandonedTimedOutStartWithItsWarning' => [
		'config'   => [
			'available' => true,
			'jobs'      => [
				[
					'id'      => '',
					'started' => 1800,
					'state'   => 'ABANDONED',
					'error'   => '',
					'saved'   => false,
					'summary' => null,
				],
			],
		],
		'expected' => [
			'pending_start' => '',
			'active_job'    => [
				'id'              => '',
				'state'           => 'abandoned',
				'screen_state'    => 'failed',
				'screen_message'  => 'The test could not be completed.',
				'restore_message' => 'We could not confirm your settings were put back after the test. Please check your WP Rocket settings.',
				'ui_steps'        => [],
				'settings'        => [],
				'log_url'         => '',
				'saveable'        => false,
			],
		],
	],
	'testShouldNotShowAnAbandonedTimedOutStartThePluginRestored' => [
		'config'   => [
			'available' => true,
			'jobs'      => [
				[
					'id'              => '',
					'started'         => 1800,
					'state'           => 'ABANDONED',
					'error'           => '',
					'saved'           => false,
					'summary'         => null,
					'plugin_restored' => 'full',
				],
			],
		],
		'expected' => [ 'active_job' => null ],
	],
	'testAFinishedLastJobWithAVerifiedFullRestoreShouldSayTheSettingsAreBack' => [
		'config'   => [
			'available' => true,
			'jobs'      => [
				[
					'id'            => 'CONFIG--01HZX0000000000000000000AA',
					'started'       => 1800,
					'state'         => 'FINAL',
					'service_state' => 'succeeded',
					'error'         => '',
					'ui_steps'      => [ 1 => 'done', 2 => 'done', 3 => 'skipped', 4 => 'done' ],
					'settings'      => [ [ 'option' => 'minify_css', 'status' => 'enabled' ] ],
					'saved'         => false,
					'summary'       => [
						'outcome'          => 'succeeded',
						'restore_verified' => true,
						'restore_full'     => true,
					],
				],
			],
		],
		'expected' => [
			'active_job' => [
				'id'              => 'CONFIG--01HZX0000000000000000000AA',
				'state'           => 'final',
				'screen_state'    => 'finished',
				'screen_message'  => 'The test is finished.',
				'restore_message' => 'Your settings are as they were before the test.',
				'ui_steps'        => [ 1 => 'done', 2 => 'done', 3 => 'skipped', 4 => 'done' ],
				'settings'        => [ [ 'option' => 'minify_css', 'status' => 'enabled', 'toggleable' => true ] ],
				'log_url'         => $log_url,
				'saveable'        => false,
			],
		],
	],
];
