<?php

return [
	'testShouldRefuseALoggedOutVisitorOnConsent' => [
		'config'   => [ 'user' => 'none', 'method' => 'POST', 'path' => '/consent', 'params' => [ 'consent' => '1' ] ],
		'expected' => [ 'status' => 401 ],
	],
	'testShouldRefuseALoggedOutVisitorOnStart' => [
		'config'   => [ 'user' => 'none', 'method' => 'POST', 'path' => '/jobs', 'params' => [] ],
		'expected' => [ 'status' => 401 ],
	],
	'testShouldRefuseALoggedOutVisitorOnStatus' => [
		'config'   => [ 'user' => 'none', 'method' => 'GET', 'path' => '/jobs', 'params' => [] ],
		'expected' => [ 'status' => 401 ],
	],
	'testShouldRefuseALoggedOutVisitorOnStatusOfOne' => [
		'config'   => [ 'user' => 'none', 'method' => 'GET', 'path' => '/jobs/{job}', 'params' => [] ],
		'expected' => [ 'status' => 401 ],
	],
	'testShouldRefuseALoggedOutVisitorOnCancel' => [
		'config'   => [ 'user' => 'none', 'method' => 'POST', 'path' => '/jobs/cancel', 'params' => [] ],
		'expected' => [ 'status' => 401 ],
	],
	'testShouldRefuseALoggedOutVisitorOnCancelOfOne' => [
		'config'   => [ 'user' => 'none', 'method' => 'POST', 'path' => '/jobs/{job}/cancel', 'params' => [] ],
		'expected' => [ 'status' => 401 ],
	],
	'testShouldRefuseALoggedOutVisitorOnSave' => [
		'config'   => [ 'user' => 'none', 'method' => 'POST', 'path' => '/jobs/{job}/save', 'params' => [] ],
		'expected' => [ 'status' => 401 ],
	],
	'testShouldRefuseAUserWithoutTheCapabilityOnSave' => [
		'config'   => [ 'user' => 'editor', 'method' => 'POST', 'path' => '/jobs/{job}/save', 'params' => [] ],
		'expected' => [ 'status' => 403 ],
	],
	'testShouldRefuseAUserWithoutTheCapabilityOnConsent' => [
		'config'   => [ 'user' => 'editor', 'method' => 'POST', 'path' => '/consent', 'params' => [ 'consent' => '1' ] ],
		'expected' => [ 'status' => 403 ],
	],
	'testShouldRefuseAUserWithoutTheCapabilityOnStart' => [
		'config'   => [ 'user' => 'editor', 'method' => 'POST', 'path' => '/jobs', 'params' => [] ],
		'expected' => [ 'status' => 403 ],
	],
	'testShouldRefuseAUserWithoutTheCapabilityOnStatus' => [
		'config'   => [ 'user' => 'editor', 'method' => 'GET', 'path' => '/jobs', 'params' => [] ],
		'expected' => [ 'status' => 403 ],
	],
	'testShouldRefuseAUserWithoutTheCapabilityOnStatusOfOne' => [
		'config'   => [ 'user' => 'editor', 'method' => 'GET', 'path' => '/jobs/{job}', 'params' => [] ],
		'expected' => [ 'status' => 403 ],
	],
	'testShouldRefuseAUserWithoutTheCapabilityOnCancel' => [
		'config'   => [ 'user' => 'editor', 'method' => 'POST', 'path' => '/jobs/cancel', 'params' => [] ],
		'expected' => [ 'status' => 403 ],
	],
	'testShouldRefuseAUserWithoutTheCapabilityOnCancelOfOne' => [
		'config'   => [ 'user' => 'editor', 'method' => 'POST', 'path' => '/jobs/{job}/cancel', 'params' => [] ],
		'expected' => [ 'status' => 403 ],
	],
	'testShouldRefuseALoggedOutVisitorOnLog' => [
		'config'   => [ 'user' => 'none', 'method' => 'GET', 'path' => '/jobs/{job}/log', 'params' => [] ],
		'expected' => [ 'status' => 401 ],
	],
	'testShouldRefuseAUserWithoutTheCapabilityOnLog' => [
		'config'   => [ 'user' => 'editor', 'method' => 'GET', 'path' => '/jobs/{job}/log', 'params' => [] ],
		'expected' => [ 'status' => 403 ],
	],
];
