<?php

return [
	'testShouldSubscribeToTheExpectedEvents' => [
		'config'   => [],
		'expected' => [
			'rocket_deactivation'              => 'revoke',
			'wap_client_consent_granted'       => [ 'filter_consent_granted', 10, 3 ],
			'wp_privacy_personal_data_erasers' => 'register_eraser',
		],
	],
];
