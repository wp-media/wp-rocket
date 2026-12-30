<?php

$rocket_ai_config_licence = 'abc123|owner@example.com';
$rocket_ai_config_server  = 'https://service.example.com';

return [
	'startAsksTheIssuerForACredentialToken'        => [
		'config'   => [ 'method' => 'for_start' ],
		'expected' => [
			'credentials' => true,
			'server_url'  => $rocket_ai_config_server,
			'license_key' => $rocket_ai_config_licence,
		],
	],
	'readAsksTheIssuerForATokenWithoutCredentials' => [
		'config'   => [ 'method' => 'for_read' ],
		'expected' => [
			'credentials' => false,
			'server_url'  => $rocket_ai_config_server,
			'license_key' => $rocket_ai_config_licence,
		],
	],
	'readForAnotherUserNeedsNoLogin'               => [
		'config'   => [
			'method'     => 'for_read',
			'user_login' => 'editor',
		],
		'expected' => [
			'credentials' => false,
			'server_url'  => $rocket_ai_config_server,
			'license_key' => $rocket_ai_config_licence,
		],
	],
	'licenceIsTrimmed'                             => [
		'config'   => [
			'method' => 'for_start',
			'key'    => '  abc123 ',
			'email'  => ' owner@example.com  ',
		],
		'expected' => [
			'credentials' => true,
			'server_url'  => $rocket_ai_config_server,
			'license_key' => $rocket_ai_config_licence,
		],
	],
	'serviceAddressIsPassedAsIs'                   => [
		'config'   => [
			'method'      => 'for_start',
			'service_url' => 'https://other.example.com:8443/base',
		],
		'expected' => [
			'credentials' => true,
			'server_url'  => 'https://other.example.com:8443/base',
			'license_key' => $rocket_ai_config_licence,
		],
	],
	'noServiceAddressIsAnError'                    => [
		'config'   => [
			'method'      => 'for_start',
			'service_url' => '',
		],
		'expected' => [ 'error' => 'auto_config_no_service' ],
	],
	'noKeyIsAnError'                               => [
		'config'   => [
			'method' => 'for_start',
			'key'    => ' ',
		],
		'expected' => [ 'error' => 'auto_config_no_licence' ],
	],
	'noEmailIsAnError'                             => [
		'config'   => [
			'method' => 'for_read',
			'email'  => '',
		],
		'expected' => [ 'error' => 'auto_config_no_licence' ],
	],
	'noConsentIsAnErrorForAStart'                  => [
		'config'   => [
			'method'  => 'for_start',
			'consent' => false,
		],
		'expected' => [ 'error' => 'auto_config_consent_required' ],
	],
	'noConsentIsAnErrorForARead'                   => [
		'config'   => [
			'method'  => 'for_read',
			'consent' => false,
		],
		'expected' => [ 'error' => 'auto_config_consent_required' ],
	],
];
