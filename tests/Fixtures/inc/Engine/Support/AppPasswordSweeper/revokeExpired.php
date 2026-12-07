<?php
/**
 * Shared by the unit (throttle) and integration (sweep) tests.
 */

$passwords = [
	'rocket_expired'    => [
		'product'  => 'wprocket',
		'backdate' => true,
	],
	'other_expired'     => [
		'product'  => 'imagify',
		'backdate' => true,
	],
	'untracked_expired' => [
		'untracked_wap' => true,
		'backdate'      => true,
	],
	'untracked_fresh'   => [
		'untracked_wap' => true,
	],
	'own_expired'       => [
		'backdate' => true,
	],
	'own_fresh'         => [],
];

return [
	'revoke_expired_wp_rocket_and_untracked_passwords' => [
		'config'   => [
			'multisite' => false,
			'last_run'  => false,
			'passwords' => $passwords,
		],
		'expected' => [
			'throttle_set'     => false,
			'throttle_seconds' => 0,
			'swept'            => true,
			'kept'             => [ 'other_expired', 'untracked_fresh', 'own_expired', 'own_fresh' ],
			'revoked'          => [ 'rocket_expired', 'untracked_expired' ],
			'token_forgotten'  => true,
		],
	],
	'keep_fresh_wp_rocket_password'                    => [
		'config'   => [
			'multisite' => false,
			'last_run'  => false,
			'passwords' => [
				'rocket_fresh' => [
					'product' => 'wprocket',
				],
				'own_expired'  => [
					'backdate' => true,
				],
			],
		],
		'expected' => [
			'throttle_set'     => false,
			'throttle_seconds' => 0,
			'swept'            => true,
			'kept'             => [ 'rocket_fresh', 'own_expired' ],
			'revoked'          => [],
			'token_forgotten'  => false,
		],
	],
	'sweep_and_set_throttle_on_multisite'              => [
		'config'   => [
			'multisite' => true,
			'last_run'  => false,
			'passwords' => $passwords,
		],
		'expected' => [
			'throttle_set'     => true,
			'throttle_seconds' => 3000,
			'swept'            => true,
			'kept'             => [ 'other_expired', 'untracked_fresh', 'own_expired', 'own_fresh' ],
			'revoked'          => [ 'rocket_expired', 'untracked_expired' ],
			'token_forgotten'  => true,
		],
	],
	'skip_when_another_site_swept_recently'            => [
		'config'   => [
			'multisite' => true,
			'last_run'  => 1700000000,
			'passwords' => $passwords,
		],
		'expected' => [
			'throttle_set'     => false,
			'throttle_seconds' => 0,
			'swept'            => false,
			'kept'             => [ 'rocket_expired', 'other_expired', 'untracked_expired', 'untracked_fresh', 'own_expired', 'own_fresh' ],
			'revoked'          => [],
			'token_forgotten'  => false,
		],
	],
];
