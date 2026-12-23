<?php

$settings = [
	'lazyload'          => 1,
	'lazyload_iframes'  => 1,
	'lazyload_youtube'  => 1,
	'minify_css'        => 1,
	'consumer_key'      => 'key',
	'cache_logged_user' => 1,
	'exclude_css'       => [ '/a.css' ],
];

return [
	'testSaveWithNothingRejectedShouldChangeNothing' => [
		'config'   => [
			'settings' => $settings,
			'rows'     => [ [ 'option' => 'lazyload', 'status' => 'enabled' ], [ 'option' => 'lazyload_iframes', 'status' => 'enabled' ], [ 'option' => 'lazyload_youtube', 'status' => 'enabled' ], [ 'option' => 'consumer_key', 'status' => 'enabled' ] ],
			'rejected' => [],
			'saves'    => 1,
		],
		'expected' => [
			'status'  => 200,
			'code'    => 'saved',
			'changed' => [],
		],
	],
	'testSaveShouldSwitchOffOnlyTheRejectedKey' => [
		'config'   => [
			'settings' => $settings,
			'rows'     => [ [ 'option' => 'lazyload', 'status' => 'enabled' ], [ 'option' => 'lazyload_iframes', 'status' => 'enabled' ], [ 'option' => 'lazyload_youtube', 'status' => 'enabled' ], [ 'option' => 'consumer_key', 'status' => 'enabled' ] ],
			'rejected' => [ 'lazyload' ],
			'saves'    => 1,
		],
		'expected' => [
			'status'  => 200,
			'code'    => 'saved',
			'changed' => [ 'lazyload' ],
		],
	],
	'testSaveShouldSwitchYouTubeOffWithIframes' => [
		'config'   => [
			'settings' => $settings,
			'rows'     => [ [ 'option' => 'lazyload', 'status' => 'enabled' ], [ 'option' => 'lazyload_iframes', 'status' => 'enabled' ], [ 'option' => 'lazyload_youtube', 'status' => 'enabled' ], [ 'option' => 'consumer_key', 'status' => 'enabled' ] ],
			'rejected' => [ 'lazyload_iframes' ],
			'saves'    => 1,
		],
		'expected' => [
			'status'  => 200,
			'code'    => 'saved',
			'changed' => [ 'lazyload_iframes', 'lazyload_youtube' ],
		],
	],
	'testSaveShouldTurnOnTheTickedKeysThatAreOff' => [
		'config'   => [
			'settings' => array_merge( $settings, [ 'lazyload' => 0, 'lazyload_iframes' => 0, 'lazyload_youtube' => 0 ] ),
			'rows'     => [ [ 'option' => 'lazyload', 'status' => 'enabled' ], [ 'option' => 'lazyload_iframes', 'status' => 'enabled' ], [ 'option' => 'lazyload_youtube', 'status' => 'enabled' ], [ 'option' => 'consumer_key', 'status' => 'enabled' ] ],
			'rejected' => [],
			'saves'    => 1,
		],
		'expected' => [
			'status'  => 200,
			'code'    => 'saved',
			'changed' => [ 'lazyload', 'lazyload_iframes', 'lazyload_youtube' ],
		],
	],
	'testSaveShouldWriteYouTubeOffWhenIframesIsStoredOffAndNotTested' => [
		'config'   => [
			'settings' => array_merge( $settings, [ 'lazyload' => 0, 'lazyload_iframes' => 0, 'lazyload_youtube' => 1 ] ),
			'rows'     => [ [ 'option' => 'lazyload', 'status' => 'enabled' ], [ 'option' => 'lazyload_youtube', 'status' => 'enabled' ] ],
			'rejected' => [],
			'saves'    => 1,
		],
		'expected' => [
			'status'  => 200,
			'code'    => 'saved',
			'changed' => [ 'lazyload', 'lazyload_youtube' ],
		],
	],
	'testSaveShouldNeverWriteAKeyOutsideTheAllowList' => [
		'config'   => [
			'settings' => $settings,
			'rows'     => [ [ 'option' => 'lazyload', 'status' => 'enabled' ], [ 'option' => 'lazyload_iframes', 'status' => 'enabled' ], [ 'option' => 'lazyload_youtube', 'status' => 'enabled' ], [ 'option' => 'consumer_key', 'status' => 'enabled' ] ],
			'rejected' => [ 'consumer_key', 'cache_logged_user', 'exclude_css' ],
			'saves'    => 1,
		],
		'expected' => [
			'status'  => 200,
			'code'    => 'saved',
			'changed' => [],
		],
	],
	'testASecondSaveShouldBeRefused' => [
		'config'   => [
			'settings' => $settings,
			'rows'     => [ [ 'option' => 'lazyload', 'status' => 'enabled' ], [ 'option' => 'lazyload_iframes', 'status' => 'enabled' ], [ 'option' => 'lazyload_youtube', 'status' => 'enabled' ], [ 'option' => 'consumer_key', 'status' => 'enabled' ] ],
			'rejected' => [ 'lazyload' ],
			'saves'    => 2,
		],
		'expected' => [
			'status'  => 409,
			'code'    => 'not_saveable',
			'changed' => [ 'lazyload' ],
		],
	],
	'testAnUnknownJobShouldAnswer404' => [
		'config'   => [
			'settings' => $settings,
			'rows'     => null,
			'rejected' => [ 'lazyload' ],
			'saves'    => 1,
		],
		'expected' => [
			'status'  => 404,
			'code'    => 'no_job',
			'changed' => [],
		],
	],
	'testAnotherJobIdShouldAnswer404' => [
		'config'   => [
			'settings' => $settings,
			'rows'     => [ [ 'option' => 'lazyload', 'status' => 'enabled' ], [ 'option' => 'lazyload_iframes', 'status' => 'enabled' ], [ 'option' => 'lazyload_youtube', 'status' => 'enabled' ], [ 'option' => 'consumer_key', 'status' => 'enabled' ] ],
			'job_id'   => 'CONFIG--01HZX0000000000000000000BB',
			'rejected' => [ 'lazyload' ],
			'saves'    => 1,
		],
		'expected' => [
			'status'  => 404,
			'code'    => 'no_job',
			'changed' => [],
		],
	],
	'testSaveShouldPutTheCopyBackFirstThenWriteTheChosenState' => [
		'config'   => [
			'settings' => array_merge( $settings, [ 'cache_logged_user' => 0 ] ),
			'rows'     => [ [ 'option' => 'lazyload', 'status' => 'enabled' ], [ 'option' => 'lazyload_iframes', 'status' => 'enabled' ], [ 'option' => 'lazyload_youtube', 'status' => 'enabled' ] ],
			'copy'     => [ 'lazyload' => 0, 'cache_logged_user' => 1 ],
			'rejected' => [],
			'saves'    => 1,
		],
		'expected' => [
			'status'  => 200,
			'code'    => 'saved',
			'saved'   => true,
			'changed' => [ 'cache_logged_user' ],
		],
	],
	'testSaveShouldBeRefusedWhenTheCopyCannotBePutBack' => [
		'config'   => [
			'settings' => $settings,
			'rows'     => [ [ 'option' => 'lazyload', 'status' => 'enabled' ], [ 'option' => 'lazyload_iframes', 'status' => 'enabled' ], [ 'option' => 'lazyload_youtube', 'status' => 'enabled' ] ],
			'copy'     => [ 'lazyload' => 0 ],
			'fails'    => true,
			'rejected' => [ 'lazyload_iframes' ],
			'saves'    => 1,
		],
		'expected' => [
			'status'  => 409,
			'code'    => 'restore_failed',
			'message' => 'Your settings could not be put back before saving, so nothing was saved. Try again in a moment.',
			'saved'   => false,
			'changed' => [],
		],
	],
	'testAFailedSaveWriteShouldNotMarkTheJobSaved' => [
		'config'   => [
			'settings' => array_merge( $settings, [ 'lazyload' => 0 ] ),
			'rows'     => [ [ 'option' => 'lazyload', 'status' => 'enabled' ] ],
			'fails'    => true,
			'rejected' => [],
			'saves'    => 1,
		],
		'expected' => [
			'status'  => 503,
			'code'    => 'save_failed',
			'message' => 'We could not save your settings. Please try again.',
			'saved'   => false,
			'changed' => [],
		],
	],
	'testASettingsRowReadEmptyShouldRefuseSaveAndKeepTheLicenceKeys' => [
		'config'   => [
			'settings'    => array_merge( $settings, [ 'lazyload' => 0 ] ),
			'rows'        => [ [ 'option' => 'lazyload', 'status' => 'enabled' ] ],
			'reads_empty' => true,
			'rejected'    => [],
			'saves'       => 1,
		],
		'expected' => [
			'status'  => 503,
			'code'    => 'save_failed',
			'message' => 'We could not save your settings. Please try again.',
			'saved'   => false,
			'changed' => [],
		],
	],
	'testSaveDuringTheRetryGapShouldSayHowLongToWait' => [
		'config'   => [
			'settings'    => $settings,
			'rows'        => [ [ 'option' => 'lazyload', 'status' => 'enabled' ] ],
			'copy'        => [ 'lazyload' => 0 ],
			'next_try_in' => 120,
			'rejected'    => [],
			'saves'       => 1,
		],
		'expected' => [
			'status'      => 409,
			'code'        => 'restore_failed',
			'retry_after' => 120,
			'saved'       => false,
			'changed'     => [],
		],
	],
];
