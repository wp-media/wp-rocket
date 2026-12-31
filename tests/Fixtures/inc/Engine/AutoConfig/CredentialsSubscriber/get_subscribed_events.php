<?php

return [
	'testShouldSubscribeToTheExpectedEvents' => [
		'config'   => [],
		'expected' => [
			'rocket_deactivation'                         => 'revoke',
			'wp_authenticate_application_password_errors' => [ 'check_password', 10, 3 ],
			'rest_authentication_errors'                  => [ 'authenticate_early', 89 ],
			'rocket_auto_config_revoke_expired_passwords' => 'sweep',
			'wp_privacy_personal_data_erasers'            => 'register_eraser',
		],
	],
];
