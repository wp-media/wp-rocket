<?php

return [
	'testShouldSaveTheConsent' => [
		'config'   => [ 'user_id' => 7 ],
		'expected' => [
			'meta_key'   => 'rocket_auto_config_consent',
			'meta_value' => 1,
		],
	],
];
