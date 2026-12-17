<?php

$rocket_ai_config_user = function ( array $fields ) {
	return json_decode( json_encode( array_merge( [ 'ID' => 1 ], $fields ) ) );
};

return [
	// Fails closed: anything but boolean true is off, including no data and a missing field.
	'testShouldReturnFalseWhenNotObject'          => [
		'data'     => [],
		'expected' => false,
	],
	'testShouldReturnFalseWhenFalseGiven'         => [
		'data'     => false,
		'expected' => false,
	],
	'testShouldReturnFalseWhenPropertyNotSet'     => [
		'data'     => $rocket_ai_config_user( [] ),
		'expected' => false,
	],
	'testShouldReturnFalseWhenNull'               => [
		'data'     => $rocket_ai_config_user( [ 'can_use_ai_configurator' => null ] ),
		'expected' => false,
	],
	'testShouldReturnTrueWhenTrue'                => [
		'data'     => $rocket_ai_config_user( [ 'can_use_ai_configurator' => true ] ),
		'expected' => true,
	],
	'testShouldReturnFalseWhenFalse'              => [
		'data'     => $rocket_ai_config_user( [ 'can_use_ai_configurator' => false ] ),
		'expected' => false,
	],
	'testShouldReturnFalseWhenStringTrue'         => [
		'data'     => $rocket_ai_config_user( [ 'can_use_ai_configurator' => 'true' ] ),
		'expected' => false,
	],
	'testShouldReturnFalseWhenOne'                => [
		'data'     => $rocket_ai_config_user( [ 'can_use_ai_configurator' => 1 ] ),
		'expected' => false,
	],
	// The support chat's flag says nothing about this feature.
	'testShouldReturnFalseWhenOnlyCanUseAiIsTrue' => [
		'data'     => $rocket_ai_config_user( [ 'can_use_ai' => true ] ),
		'expected' => false,
	],
	'testShouldReturnFalseWhenLicenceRejected'    => [
		'data'     => $rocket_ai_config_user( [ 'can_use_ai_configurator' => true ] ),
		'expected' => false,
		'rejected' => true,
	],
];
