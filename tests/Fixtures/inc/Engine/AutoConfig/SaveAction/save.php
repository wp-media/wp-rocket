<?php

return [
	'nothing rejected: no write, job saved' => [
		'config'   => [ 'rows' => [ [ 'option' => 'lazyload', 'status' => 'enabled' ], [ 'option' => 'lazyload_iframes', 'status' => 'enabled' ], [ 'option' => 'lazyload_youtube', 'status' => 'enabled' ], [ 'option' => 'minify_css', 'status' => 'enabled_unverified' ], [ 'option' => 'image_dimensions', 'status' => 'disabled' ], [ 'option' => 'delay_js', 'status' => 'enabled' ], [ 'option' => 'consumer_key', 'status' => 'enabled' ] ], 'stored' => [ 'lazyload' => 1, 'lazyload_iframes' => 1, 'lazyload_youtube' => 1, 'minify_css' => '1', 'image_dimensions' => 1, 'delay_js' => 1, 'consumer_key' => 1, 'cache_logged_user' => 1 ] ],
		'expected' => [ 'success' => true, 'code' => 'saved', 'changed' => [], 'writes' => 0, 'unlocks' => 1, 'marks' => 1, 'settings' => [ 'lazyload' => 1, 'lazyload_iframes' => 1, 'lazyload_youtube' => 1, 'minify_css' => '1', 'image_dimensions' => 1, 'delay_js' => 1, 'consumer_key' => 1, 'cache_logged_user' => 1 ] ],
	],
	'one rejected is written to 0 and the others are kept' => [
		'config'   => [ 'rows' => [ [ 'option' => 'lazyload', 'status' => 'enabled' ], [ 'option' => 'lazyload_iframes', 'status' => 'enabled' ], [ 'option' => 'lazyload_youtube', 'status' => 'enabled' ], [ 'option' => 'minify_css', 'status' => 'enabled_unverified' ], [ 'option' => 'image_dimensions', 'status' => 'disabled' ], [ 'option' => 'delay_js', 'status' => 'enabled' ], [ 'option' => 'consumer_key', 'status' => 'enabled' ] ], 'stored' => [ 'lazyload' => 1, 'lazyload_iframes' => 1, 'lazyload_youtube' => 1, 'minify_css' => '1', 'image_dimensions' => 1, 'delay_js' => 1, 'consumer_key' => 1, 'cache_logged_user' => 1 ], 'rejected' => [ 'lazyload' ] ],
		'expected' => [ 'success' => true, 'code' => 'saved', 'changed' => [ 'lazyload' ], 'writes' => 1, 'unlocks' => 1, 'marks' => 1, 'settings' => [ 'lazyload' => 0, 'lazyload_iframes' => 1, 'lazyload_youtube' => 1, 'minify_css' => '1', 'image_dimensions' => 1, 'delay_js' => 1, 'consumer_key' => 1, 'cache_logged_user' => 1 ] ],
	],
	'rejecting iframes also reports YouTube, switched off by the sanitizer' => [
		'config'   => [ 'rows' => [ [ 'option' => 'lazyload', 'status' => 'enabled' ], [ 'option' => 'lazyload_iframes', 'status' => 'enabled' ], [ 'option' => 'lazyload_youtube', 'status' => 'enabled' ], [ 'option' => 'minify_css', 'status' => 'enabled_unverified' ], [ 'option' => 'image_dimensions', 'status' => 'disabled' ], [ 'option' => 'delay_js', 'status' => 'enabled' ], [ 'option' => 'consumer_key', 'status' => 'enabled' ] ], 'stored' => [ 'lazyload' => 1, 'lazyload_iframes' => 1, 'lazyload_youtube' => 1, 'minify_css' => '1', 'image_dimensions' => 1, 'delay_js' => 1, 'consumer_key' => 1, 'cache_logged_user' => 1 ], 'rejected' => [ 'lazyload_iframes' ] ],
		'expected' => [ 'success' => true, 'code' => 'saved', 'changed' => [ 'lazyload_iframes', 'lazyload_youtube' ], 'writes' => 1, 'unlocks' => 1, 'marks' => 1 ],
	],
	'a string 1 value is switched off' => [
		'config'   => [ 'rows' => [ [ 'option' => 'lazyload', 'status' => 'enabled' ], [ 'option' => 'lazyload_iframes', 'status' => 'enabled' ], [ 'option' => 'lazyload_youtube', 'status' => 'enabled' ], [ 'option' => 'minify_css', 'status' => 'enabled_unverified' ], [ 'option' => 'image_dimensions', 'status' => 'disabled' ], [ 'option' => 'delay_js', 'status' => 'enabled' ], [ 'option' => 'consumer_key', 'status' => 'enabled' ] ], 'stored' => [ 'lazyload' => 1, 'lazyload_iframes' => 1, 'lazyload_youtube' => 1, 'minify_css' => '1', 'image_dimensions' => 1, 'delay_js' => 1, 'consumer_key' => 1, 'cache_logged_user' => 1 ], 'rejected' => [ 'minify_css' ] ],
		'expected' => [ 'success' => true, 'code' => 'saved', 'changed' => [ 'minify_css' ], 'writes' => 1, 'unlocks' => 1, 'marks' => 1 ],
	],
	'keys outside the allow-list, delay_js and consumer_key are never written' => [
		'config'   => [ 'rows' => [ [ 'option' => 'lazyload', 'status' => 'enabled' ], [ 'option' => 'lazyload_iframes', 'status' => 'enabled' ], [ 'option' => 'lazyload_youtube', 'status' => 'enabled' ], [ 'option' => 'minify_css', 'status' => 'enabled_unverified' ], [ 'option' => 'image_dimensions', 'status' => 'disabled' ], [ 'option' => 'delay_js', 'status' => 'enabled' ], [ 'option' => 'consumer_key', 'status' => 'enabled' ] ], 'stored' => [ 'lazyload' => 1, 'lazyload_iframes' => 1, 'lazyload_youtube' => 1, 'minify_css' => '1', 'image_dimensions' => 1, 'delay_js' => 1, 'consumer_key' => 1, 'cache_logged_user' => 1 ], 'rejected' => [ 'consumer_key', 'delay_js', 'cache_logged_user' ] ],
		'expected' => [ 'success' => true, 'code' => 'saved', 'changed' => [], 'writes' => 0, 'unlocks' => 1, 'marks' => 1, 'settings' => [ 'lazyload' => 1, 'lazyload_iframes' => 1, 'lazyload_youtube' => 1, 'minify_css' => '1', 'image_dimensions' => 1, 'delay_js' => 1, 'consumer_key' => 1, 'cache_logged_user' => 1 ] ],
	],
	'disabled rows and unknown keys are ignored' => [
		'config'   => [ 'rows' => [ [ 'option' => 'lazyload', 'status' => 'enabled' ], [ 'option' => 'lazyload_iframes', 'status' => 'enabled' ], [ 'option' => 'lazyload_youtube', 'status' => 'enabled' ], [ 'option' => 'minify_css', 'status' => 'enabled_unverified' ], [ 'option' => 'image_dimensions', 'status' => 'disabled' ], [ 'option' => 'delay_js', 'status' => 'enabled' ], [ 'option' => 'consumer_key', 'status' => 'enabled' ] ], 'stored' => [ 'lazyload' => 1, 'lazyload_iframes' => 1, 'lazyload_youtube' => 1, 'minify_css' => '1', 'image_dimensions' => 1, 'delay_js' => 1, 'consumer_key' => 1, 'cache_logged_user' => 1 ], 'rejected' => [ 'image_dimensions', 'unknown' ] ],
		'expected' => [ 'success' => true, 'code' => 'saved', 'changed' => [], 'writes' => 0, 'unlocks' => 1, 'marks' => 1, 'settings' => [ 'lazyload' => 1, 'lazyload_iframes' => 1, 'lazyload_youtube' => 1, 'minify_css' => '1', 'image_dimensions' => 1, 'delay_js' => 1, 'consumer_key' => 1, 'cache_logged_user' => 1 ] ],
	],
	'a stored value that is not exactly 1 is skipped' => [
		'config'   => [ 'rows' => [ [ 'option' => 'lazyload', 'status' => 'enabled' ], [ 'option' => 'minify_js', 'status' => 'enabled' ] ], 'stored' => [ 'lazyload' => 2, 'minify_js' => true ], 'rejected' => [ 'lazyload', 'minify_js' ] ],
		'expected' => [ 'success' => true, 'code' => 'saved', 'changed' => [], 'writes' => 0, 'unlocks' => 1, 'marks' => 1 ],
	],
	'a missing stored key is skipped' => [
		'config'   => [ 'rows' => [ [ 'option' => 'lazyload', 'status' => 'enabled' ], [ 'option' => 'lazyload_iframes', 'status' => 'enabled' ], [ 'option' => 'lazyload_youtube', 'status' => 'enabled' ], [ 'option' => 'minify_css', 'status' => 'enabled_unverified' ], [ 'option' => 'image_dimensions', 'status' => 'disabled' ], [ 'option' => 'delay_js', 'status' => 'enabled' ], [ 'option' => 'consumer_key', 'status' => 'enabled' ] ], 'stored' => [], 'rejected' => [ 'lazyload' ] ],
		'expected' => [ 'success' => true, 'code' => 'saved', 'changed' => [], 'writes' => 0, 'unlocks' => 1, 'marks' => 1 ],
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
		'config'   => [ 'rows' => [ [ 'option' => 'lazyload', 'status' => 'enabled' ], [ 'option' => 'lazyload_iframes', 'status' => 'enabled' ], [ 'option' => 'lazyload_youtube', 'status' => 'enabled' ], [ 'option' => 'minify_css', 'status' => 'enabled_unverified' ], [ 'option' => 'image_dimensions', 'status' => 'disabled' ], [ 'option' => 'delay_js', 'status' => 'enabled' ], [ 'option' => 'consumer_key', 'status' => 'enabled' ] ], 'stored' => [ 'lazyload' => 1, 'lazyload_iframes' => 1, 'lazyload_youtube' => 1, 'minify_css' => '1', 'image_dimensions' => 1, 'delay_js' => 1, 'consumer_key' => 1, 'cache_logged_user' => 1 ], 'saveable' => [ false ], 'rejected' => [ 'lazyload' ] ],
		'expected' => [ 'success' => false, 'code' => 'not_saveable', 'changed' => [], 'writes' => 0, 'unlocks' => 0, 'marks' => 0, 'settings' => [ 'lazyload' => 1, 'lazyload_iframes' => 1, 'lazyload_youtube' => 1, 'minify_css' => '1', 'image_dimensions' => 1, 'delay_js' => 1, 'consumer_key' => 1, 'cache_logged_user' => 1 ] ],
	],
	'lock busy: no write' => [
		'config'   => [ 'rows' => [ [ 'option' => 'lazyload', 'status' => 'enabled' ], [ 'option' => 'lazyload_iframes', 'status' => 'enabled' ], [ 'option' => 'lazyload_youtube', 'status' => 'enabled' ], [ 'option' => 'minify_css', 'status' => 'enabled_unverified' ], [ 'option' => 'image_dimensions', 'status' => 'disabled' ], [ 'option' => 'delay_js', 'status' => 'enabled' ], [ 'option' => 'consumer_key', 'status' => 'enabled' ] ], 'stored' => [ 'lazyload' => 1, 'lazyload_iframes' => 1, 'lazyload_youtube' => 1, 'minify_css' => '1', 'image_dimensions' => 1, 'delay_js' => 1, 'consumer_key' => 1, 'cache_logged_user' => 1 ], 'lock' => false, 'rejected' => [ 'lazyload' ] ],
		'expected' => [ 'success' => false, 'code' => 'busy', 'changed' => [], 'writes' => 0, 'unlocks' => 0, 'marks' => 0, 'settings' => [ 'lazyload' => 1, 'lazyload_iframes' => 1, 'lazyload_youtube' => 1, 'minify_css' => '1', 'image_dimensions' => 1, 'delay_js' => 1, 'consumer_key' => 1, 'cache_logged_user' => 1 ] ],
	],
	'not saveable any more under the lock: no write, lock released' => [
		'config'   => [ 'rows' => [ [ 'option' => 'lazyload', 'status' => 'enabled' ], [ 'option' => 'lazyload_iframes', 'status' => 'enabled' ], [ 'option' => 'lazyload_youtube', 'status' => 'enabled' ], [ 'option' => 'minify_css', 'status' => 'enabled_unverified' ], [ 'option' => 'image_dimensions', 'status' => 'disabled' ], [ 'option' => 'delay_js', 'status' => 'enabled' ], [ 'option' => 'consumer_key', 'status' => 'enabled' ] ], 'stored' => [ 'lazyload' => 1, 'lazyload_iframes' => 1, 'lazyload_youtube' => 1, 'minify_css' => '1', 'image_dimensions' => 1, 'delay_js' => 1, 'consumer_key' => 1, 'cache_logged_user' => 1 ], 'saveable' => [ true, false ], 'rejected' => [ 'lazyload' ] ],
		'expected' => [ 'success' => false, 'code' => 'not_saveable', 'changed' => [], 'writes' => 0, 'unlocks' => 1, 'marks' => 0, 'settings' => [ 'lazyload' => 1, 'lazyload_iframes' => 1, 'lazyload_youtube' => 1, 'minify_css' => '1', 'image_dimensions' => 1, 'delay_js' => 1, 'consumer_key' => 1, 'cache_logged_user' => 1 ] ],
	],
	'mark_saved fails after the write: an error' => [
		'config'   => [ 'rows' => [ [ 'option' => 'lazyload', 'status' => 'enabled' ], [ 'option' => 'lazyload_iframes', 'status' => 'enabled' ], [ 'option' => 'lazyload_youtube', 'status' => 'enabled' ], [ 'option' => 'minify_css', 'status' => 'enabled_unverified' ], [ 'option' => 'image_dimensions', 'status' => 'disabled' ], [ 'option' => 'delay_js', 'status' => 'enabled' ], [ 'option' => 'consumer_key', 'status' => 'enabled' ] ], 'stored' => [ 'lazyload' => 1, 'lazyload_iframes' => 1, 'lazyload_youtube' => 1, 'minify_css' => '1', 'image_dimensions' => 1, 'delay_js' => 1, 'consumer_key' => 1, 'cache_logged_user' => 1 ], 'rejected' => [ 'lazyload' ], 'mark_saved' => [ false ] ],
		'expected' => [ 'success' => false, 'code' => 'error', 'changed' => [ 'lazyload' ], 'writes' => 1, 'unlocks' => 1, 'marks' => 1 ],
	],
	'a retry after a failed mark writes nothing and marks the job saved' => [
		'config'   => [ 'rows' => [ [ 'option' => 'lazyload', 'status' => 'enabled' ], [ 'option' => 'lazyload_iframes', 'status' => 'enabled' ], [ 'option' => 'lazyload_youtube', 'status' => 'enabled' ], [ 'option' => 'minify_css', 'status' => 'enabled_unverified' ], [ 'option' => 'image_dimensions', 'status' => 'disabled' ], [ 'option' => 'delay_js', 'status' => 'enabled' ], [ 'option' => 'consumer_key', 'status' => 'enabled' ] ], 'stored' => [ 'lazyload' => 1, 'lazyload_iframes' => 1, 'lazyload_youtube' => 1, 'minify_css' => '1', 'image_dimensions' => 1, 'delay_js' => 1, 'consumer_key' => 1, 'cache_logged_user' => 1 ], 'rejected' => [ 'lazyload' ], 'mark_saved' => [ false, true ], 'runs' => 2 ],
		'expected' => [ 'success' => true, 'code' => 'saved', 'changed' => [], 'writes' => 1, 'unlocks' => 2, 'marks' => 2 ],
	],
];
