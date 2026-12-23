<?php

$rocket_cases = [
	'testShouldContainKnownAllowedKeyByDefault'  => [
		'config'   => [
			'filter_callback' => null,
		],
		'expected' => [
			'contains'         => 'cache_webp',
			'does_not_contain' => 'analytics_enabled',
		],
	],
	'testShouldNotContainCredentialKeyByDefault' => [
		'config'   => [
			'filter_callback' => null,
		],
		'expected' => [
			'contains'         => 'minify_css',
			'does_not_contain' => 'secret_cache_key',
		],
	],
	'testShouldContainCustomKeyWhenFilterAddsIt' => [
		'config'   => [
			'filter_callback' => static function ( array $allowlist ): array {
				$allowlist[] = 'my_custom_key';
				return $allowlist;
			},
		],
		'expected' => [
			'contains'         => 'my_custom_key',
			'does_not_contain' => null,
		],
	],
	'testShouldNotContainKeyWhenFilterRemovesIt' => [
		'config'   => [
			'filter_callback' => static function ( array $allowlist ): array {
				return array_values(
					array_filter(
						$allowlist,
						static function ( string $option_key ): bool {
							return 'cache_webp' !== $option_key;
						}
					)
				);
			},
		],
		'expected' => [
			'contains'         => null,
			'does_not_contain' => 'cache_webp',
		],
	],
];

// The settings copy of the AI configurator test (Snapshot) relies on the default allowlist holding no secret.
foreach ( WP_Rocket\Engine\AutoConfig\Snapshot::DENYLIST as $rocket_denied ) {
	$rocket_cases[ 'testShouldNotContainTheSecret_' . $rocket_denied ] = [
		'config'   => [
			'filter_callback' => null,
		],
		'expected' => [
			'contains'         => 'lazyload',
			'does_not_contain' => $rocket_denied,
		],
	];
}

return $rocket_cases;
