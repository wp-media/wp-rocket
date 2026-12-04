<?php
/**
 * Shared by the unit test (network throttle) and the integration test (the sweep itself).
 *
 * Config:
 * - `multisite`: unit, the is_multisite() result. Integration skips the case when it doesn't match the run.
 * - `last_run`: value of the rocket_wap_sweep_last_run site transient, false when no site swept recently.
 * - `passwords`: integration, Application Passwords to create, keyed by a label. A `product` makes it a chat
 *   password minted by the library for that product; `untracked_wap` creates one with the library's app_id that
 *   no site tracks; without either it is the user's own. `backdate` moves its creation two hours back.
 *
 * Expected:
 * - `throttle_set` / `throttle_seconds`: unit, whether the sweep sets the site transient, and for how long.
 * - `swept`: unit, whether the users with a WAP password are looked up.
 * - `kept` / `revoked`: integration, labels of the passwords that must survive or be gone after the sweep.
 * - `token_forgotten`: integration, whether the token cached for the WP Rocket chat is deleted.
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
