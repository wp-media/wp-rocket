<?php

$zone = 'https://api.cloudflare.com/client/v4/zones/12234';

return [
	'testARestoreFlippingCloudflareSettingsShouldPushNothing' => [
		'config'   => [
			'stored' => [
				'cloudflare_devmode'       => 1,
				'cloudflare_auto_settings' => 1,
				'cloudflare_old_settings'  => '',
			],
			'values' => [
				'cloudflare_devmode'       => 0,
				'cloudflare_auto_settings' => 0,
			],
			'http'   => [
				$zone => [
					'response' => [ 'code' => 200 ],
					'body'     => '{"success":true,"result":{"id":"12234","name":"example.org"}}',
				],
			],
		],
		'expected' => [
			'result'   => [ 'ok' => true, 'changed' => true, 'exact' => true ],
			'requests' => [ 'GET ' . $zone ],
		],
	],
];
