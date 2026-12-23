<?php

$rocket_ai_config_args = function ( array $changes = [] ) {
	return array_merge(
		[
			'product'        => 'wprocket-ai-config',
			'server_url'     => 'https://service.example.com',
			'issuer_url'     => 'https://wp-rocket.me/wp-json/grnd/v1/configurator/token',
			'license_key'    => 'abc123|owner@example.com',
			'user_id'        => 7,
			'send_user_ref'  => true,
			'jti_tag'        => 'ai-config',
			'credentials'    => true,
			'password_label' => 'WP Rocket auto-config test',
		],
		$changes
	);
};

$rocket_ai_config_read_args = $rocket_ai_config_args( [ 'credentials' => false ] );
unset( $rocket_ai_config_read_args['password_label'] );

return [
	'startAsksForATokenWithTheSealedPassword'  => [
		'config'   => [ 'method' => 'for_start' ],
		'expected' => [ 'args' => $rocket_ai_config_args() ],
	],
	'readAsksForATokenWithoutPassword'         => [
		'config'   => [ 'method' => 'for_read' ],
		'expected' => [ 'args' => $rocket_ai_config_read_args ],
	],
	'readForAnotherUserPassesTheirLogin'       => [
		'config'   => [
			'method'     => 'for_read',
			'user_login' => 'editor',
		],
		'expected' => [ 'args' => array_merge( $rocket_ai_config_read_args, [ 'user_login' => 'editor' ] ) ],
	],
	'licenceIsTrimmed'                         => [
		'config'   => [
			'method' => 'for_start',
			'key'    => ' abc123 ',
			'email'  => " owner@example.com\n",
		],
		'expected' => [ 'args' => $rocket_ai_config_args() ],
	],
	'issuerConstantIsUsed'                     => [
		'config'   => [
			'method' => 'for_read',
			'issuer' => ' https://staging.wp-rocket.me/wp-json/grnd/v1/configurator/token ',
		],
		'expected' => [ 'args' => array_merge( $rocket_ai_config_read_args, [ 'issuer_url' => 'https://staging.wp-rocket.me/wp-json/grnd/v1/configurator/token' ] ) ],
	],
	'emptyIssuerConstantFallsBackToTheBuiltIn' => [
		'config'   => [
			'method' => 'for_start',
			'issuer' => '  ',
		],
		'expected' => [ 'args' => $rocket_ai_config_args() ],
	],
	'noServiceAddressCallsNothing'             => [
		'config'   => [
			'method'      => 'for_start',
			'service_url' => '',
		],
		'expected' => [ 'error' => 'auto_config_no_service' ],
	],
	'noLicenceKeyCallsNothing'                 => [
		'config'   => [
			'method' => 'for_start',
			'key'    => '',
		],
		'expected' => [ 'error' => 'auto_config_no_licence' ],
	],
	'noLicenceEmailCallsNothingForAReadEither' => [
		'config'   => [
			'method' => 'for_read',
			'email'  => ' ',
		],
		'expected' => [ 'error' => 'auto_config_no_licence' ],
	],
];
