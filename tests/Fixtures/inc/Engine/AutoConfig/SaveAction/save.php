<?php

$rows = [
	[ 'option' => 'lazyload', 'status' => 'enabled' ],
	[ 'option' => 'lazyload_iframes', 'status' => 'enabled' ],
	[ 'option' => 'lazyload_youtube', 'status' => 'enabled' ],
	[ 'option' => 'minify_css', 'status' => 'enabled_unverified' ],
	[ 'option' => 'image_dimensions', 'status' => 'disabled' ],
	[ 'option' => 'delay_js', 'status' => 'enabled' ],
	[ 'option' => 'remove_unused_css', 'status' => 'enabled' ],
	[ 'option' => 'consumer_key', 'status' => 'enabled' ],
];

// The settings as the test put them back: every tested setting off.
$off = [
	'lazyload'          => 0,
	'lazyload_iframes'  => 0,
	'lazyload_youtube'  => 0,
	'minify_css'        => 0,
	'image_dimensions'  => 0,
	'delay_js'          => 0,
	'remove_unused_css' => 0,
	'consumer_key'      => 'key',
	'cache_logged_user' => 1,
];

// Every tested setting on.
$on = [
	'lazyload'          => 1,
	'lazyload_iframes'  => 1,
	'lazyload_youtube'  => 1,
	'minify_css'        => '1',
	'image_dimensions'  => 1,
	'delay_js'          => 1,
	'remove_unused_css' => 1,
	'consumer_key'      => 'key',
	'cache_logged_user' => 1,
];

return [
	'ticked settings that are off are written 1, the others are not written' => [
		'config'   => [ 'rows' => $rows, 'stored' => $off ],
		'expected' => [ 'success' => true, 'code' => 'saved', 'changed' => [ 'lazyload', 'lazyload_iframes', 'lazyload_youtube', 'minify_css' ], 'writes' => 1, 'unlocks' => 1, 'marks' => 1, 'settings' => array_merge( $off, [ 'lazyload' => 1, 'lazyload_iframes' => 1, 'lazyload_youtube' => 1, 'minify_css' => 1 ] ) ],
	],
	'an unticked setting that is on is written 0' => [
		'config'   => [ 'rows' => $rows, 'stored' => $on, 'rejected' => [ 'lazyload' ] ],
		'expected' => [ 'success' => true, 'code' => 'saved', 'changed' => [ 'lazyload' ], 'writes' => 1, 'unlocks' => 1, 'marks' => 1, 'settings' => array_merge( $on, [ 'lazyload' => 0 ] ) ],
	],
	'ticked are written 1 and unticked stay 0' => [
		'config'   => [ 'rows' => $rows, 'stored' => $off, 'rejected' => [ 'minify_css' ] ],
		'expected' => [ 'success' => true, 'code' => 'saved', 'changed' => [ 'lazyload', 'lazyload_iframes', 'lazyload_youtube' ], 'writes' => 1, 'unlocks' => 1, 'marks' => 1, 'settings' => array_merge( $off, [ 'lazyload' => 1, 'lazyload_iframes' => 1, 'lazyload_youtube' => 1 ] ) ],
	],
	'iframes written 0 writes YouTube 0 even when ticked' => [
		'config'   => [ 'rows' => $rows, 'stored' => $on, 'rejected' => [ 'lazyload_iframes' ] ],
		'expected' => [ 'success' => true, 'code' => 'saved', 'changed' => [ 'lazyload_iframes', 'lazyload_youtube' ], 'writes' => 1, 'unlocks' => 1, 'marks' => 1, 'settings' => array_merge( $on, [ 'lazyload_iframes' => 0, 'lazyload_youtube' => 0 ] ) ],
	],
	'iframes stored 0 and not tested writes YouTube 0' => [
		'config'   => [ 'rows' => [ [ 'option' => 'lazyload', 'status' => 'enabled' ], [ 'option' => 'lazyload_youtube', 'status' => 'enabled' ] ], 'stored' => [ 'lazyload' => 0, 'lazyload_iframes' => 0, 'lazyload_youtube' => 1 ] ],
		'expected' => [ 'success' => true, 'code' => 'saved', 'changed' => [ 'lazyload', 'lazyload_youtube' ], 'writes' => 1, 'unlocks' => 1, 'marks' => 1, 'settings' => [ 'lazyload' => 1, 'lazyload_iframes' => 0, 'lazyload_youtube' => 0 ] ],
	],
	'iframes stored 0 and not tested keeps YouTube 0 without a write' => [
		'config'   => [ 'rows' => [ [ 'option' => 'lazyload_youtube', 'status' => 'enabled' ] ], 'stored' => [ 'lazyload_iframes' => 0, 'lazyload_youtube' => 0 ] ],
		'expected' => [ 'success' => true, 'code' => 'saved', 'changed' => [], 'writes' => 0, 'unlocks' => 1, 'marks' => 1, 'settings' => [ 'lazyload_iframes' => 0, 'lazyload_youtube' => 0 ] ],
	],
	'iframes stored 1 and not tested lets a ticked YouTube be written 1' => [
		'config'   => [ 'rows' => [ [ 'option' => 'lazyload_youtube', 'status' => 'enabled' ] ], 'stored' => [ 'lazyload_iframes' => 1, 'lazyload_youtube' => 0 ] ],
		'expected' => [ 'success' => true, 'code' => 'saved', 'changed' => [ 'lazyload_youtube' ], 'writes' => 1, 'unlocks' => 1, 'marks' => 1, 'settings' => [ 'lazyload_iframes' => 1, 'lazyload_youtube' => 1 ] ],
	],
	'nothing changes: no write, job saved' => [
		'config'   => [ 'rows' => $rows, 'stored' => $on ],
		'expected' => [ 'success' => true, 'code' => 'saved', 'changed' => [], 'writes' => 0, 'unlocks' => 1, 'marks' => 1, 'settings' => $on ],
	],
	'keys outside the allow-list, delay_js, remove_unused_css and consumer_key are never written' => [
		'config'   => [ 'rows' => $rows, 'stored' => $on, 'rejected' => [ 'consumer_key', 'delay_js', 'remove_unused_css', 'cache_logged_user' ] ],
		'expected' => [ 'success' => true, 'code' => 'saved', 'changed' => [], 'writes' => 0, 'unlocks' => 1, 'marks' => 1, 'settings' => $on ],
	],
	'disabled rows and unknown keys are ignored' => [
		'config'   => [ 'rows' => $rows, 'stored' => $on, 'rejected' => [ 'image_dimensions', 'unknown' ] ],
		'expected' => [ 'success' => true, 'code' => 'saved', 'changed' => [], 'writes' => 0, 'unlocks' => 1, 'marks' => 1, 'settings' => $on ],
	],
	'a stored value that is not exactly 1 counts as off' => [
		'config'   => [ 'rows' => [ [ 'option' => 'lazyload', 'status' => 'enabled' ], [ 'option' => 'minify_js', 'status' => 'enabled' ] ], 'stored' => [ 'lazyload' => 2, 'minify_js' => true ], 'rejected' => [ 'lazyload' ] ],
		'expected' => [ 'success' => true, 'code' => 'saved', 'changed' => [ 'minify_js' ], 'writes' => 1, 'unlocks' => 1, 'marks' => 1, 'settings' => [ 'lazyload' => 2, 'minify_js' => 1 ] ],
	],
	'a missing stored key counts as off' => [
		'config'   => [ 'rows' => $rows, 'stored' => [ 'cache_logged_user' => 1 ], 'rejected' => [ 'lazyload' ] ],
		'expected' => [ 'success' => true, 'code' => 'saved', 'changed' => [ 'lazyload_iframes', 'lazyload_youtube', 'minify_css' ], 'writes' => 1, 'unlocks' => 1, 'marks' => 1, 'settings' => [ 'cache_logged_user' => 1, 'lazyload_iframes' => 1, 'lazyload_youtube' => 1, 'minify_css' => 1 ] ],
	],
	'an empty settings row refuses Save and writes nothing' => [
		'config'   => [ 'rows' => $rows, 'stored' => [] ],
		'expected' => [ 'success' => false, 'code' => 'save_failed', 'changed' => [], 'writes' => 0, 'unlocks' => 1, 'marks' => 0, 'settings' => [] ],
	],
	'a missing settings row refuses Save and writes nothing' => [
		'config'   => [ 'rows' => $rows, 'stored' => null ],
		'expected' => [ 'success' => false, 'code' => 'save_failed', 'changed' => [], 'writes' => 0, 'unlocks' => 1, 'marks' => 0, 'settings' => null ],
	],
	'a scalar settings row refuses Save and writes nothing' => [
		'config'   => [ 'rows' => $rows, 'stored' => 'corrupt' ],
		'expected' => [ 'success' => false, 'code' => 'save_failed', 'changed' => [], 'writes' => 0, 'unlocks' => 1, 'marks' => 0, 'settings' => 'corrupt' ],
	],
	'a failed write refuses Save and does not mark the job saved' => [
		'config'   => [ 'rows' => $rows, 'stored' => $off, 'write' => [ 'ok' => false, 'changed' => false, 'exact' => false ] ],
		'expected' => [ 'success' => false, 'code' => 'save_failed', 'changed' => [], 'writes' => 1, 'unlocks' => 1, 'marks' => 0, 'settings' => $off ],
	],
	'only the changed keys are sent to the write' => [
		'config'   => [ 'rows' => $rows, 'stored' => $on, 'rejected' => [ 'lazyload' ] ],
		'expected' => [ 'success' => true, 'code' => 'saved', 'changed' => [ 'lazyload' ], 'written' => [ [ 'lazyload' => 0 ] ], 'unlocks' => 1, 'marks' => 1, 'writes' => 1 ],
	],
	'the settings are put back first, then the chosen state is written over them' => [
		'config'   => [ 'rows' => $rows, 'stored' => $on, 'restored' => $off, 'rejected' => [ 'lazyload' ] ],
		'expected' => [ 'success' => true, 'code' => 'saved', 'changed' => [ 'lazyload_iframes', 'lazyload_youtube', 'minify_css' ], 'writes' => 1, 'unlocks' => 1, 'marks' => 1, 'settles' => 1, 'settings' => array_merge( $off, [ 'lazyload_iframes' => 1, 'lazyload_youtube' => 1, 'minify_css' => 1 ] ) ],
	],
	'a restore that fails refuses Save and writes nothing' => [
		'config'   => [ 'rows' => $rows, 'stored' => $on, 'settle' => 'failed', 'rejected' => [ 'lazyload' ] ],
		'expected' => [ 'success' => false, 'code' => 'restore_failed', 'changed' => [], 'writes' => 0, 'unlocks' => 1, 'marks' => 0, 'settles' => 1, 'settings' => $on ],
	],
	'a restore waiting for its next try refuses Save and says how long to wait' => [
		'config'   => [ 'rows' => $rows, 'stored' => $on, 'settle' => 'failed', 'next_try_in' => 120, 'rejected' => [ 'lazyload' ] ],
		'expected' => [ 'success' => false, 'code' => 'restore_failed', 'changed' => [], 'writes' => 0, 'unlocks' => 1, 'marks' => 0, 'settles' => 1, 'retry_after' => 120, 'settings' => $on ],
	],
	'unknown job id' => [
		'config'   => [ 'known' => false ],
		'expected' => [ 'success' => false, 'code' => 'no_job', 'changed' => [], 'writes' => 0, 'unlocks' => 0, 'marks' => 0 ],
	],
	'invalid job id' => [
		'config'   => [ 'job_id' => 'nope' ],
		'expected' => [ 'success' => false, 'code' => 'no_job', 'changed' => [], 'writes' => 0, 'unlocks' => 0, 'marks' => 0 ],
	],
	'not saveable (not last, cancelled, failed, saved, nothing togglable)' => [
		'config'   => [ 'rows' => $rows, 'stored' => $off, 'saveable' => [ false ] ],
		'expected' => [ 'success' => false, 'code' => 'not_saveable', 'changed' => [], 'writes' => 0, 'unlocks' => 0, 'marks' => 0, 'settles' => 0, 'settings' => $off ],
	],
	'lock busy: no write' => [
		'config'   => [ 'rows' => $rows, 'stored' => $off, 'lock' => false ],
		'expected' => [ 'success' => false, 'code' => 'busy', 'changed' => [], 'writes' => 0, 'unlocks' => 0, 'marks' => 0, 'settings' => $off ],
	],
	'not saveable any more under the lock: no write, lock released' => [
		'config'   => [ 'rows' => $rows, 'stored' => $off, 'saveable' => [ true, false ] ],
		'expected' => [ 'success' => false, 'code' => 'not_saveable', 'changed' => [], 'writes' => 0, 'unlocks' => 1, 'marks' => 0, 'settles' => 0, 'settings' => $off ],
	],
	'mark_saved fails after the write: an error' => [
		'config'   => [ 'rows' => $rows, 'stored' => $on, 'rejected' => [ 'lazyload' ], 'mark_saved' => [ false ] ],
		'expected' => [ 'success' => false, 'code' => 'error', 'changed' => [ 'lazyload' ], 'writes' => 1, 'unlocks' => 1, 'marks' => 1 ],
	],
	'a retry after a failed mark writes nothing and marks the job saved' => [
		'config'   => [ 'rows' => $rows, 'stored' => $on, 'rejected' => [ 'lazyload' ], 'mark_saved' => [ false, true ], 'runs' => 2 ],
		'expected' => [ 'success' => true, 'code' => 'saved', 'changed' => [], 'writes' => 1, 'unlocks' => 2, 'marks' => 2 ],
	],
];
