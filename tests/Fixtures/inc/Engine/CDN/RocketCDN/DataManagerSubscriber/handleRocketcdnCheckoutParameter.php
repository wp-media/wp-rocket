<?php

return [
	'shouldBailOutWhenParameterNotSet' => [
		'config'   => [
			'parameter_set' => false,
			'user_role'     => 'administrator',
		],
		'expected' => [
			'token_stored' => false,
		],
	],

    'shouldBailOutWhenUserLacksPermission' => [
        'config'   => [
            'parameter_set' => true,
            'user_role'     => 'subscriber',
        ],
        'expected' => [
            'token_stored' => false,
        ],
    ],

    'shouldBailOutWhenUserDataMissing' => [
        'config'   => [
            'parameter_set' => true,
            'user_role'     => 'administrator',
            'source'        => 'banner_cta',
            'user_data'     => [
                'rocketcdn' => [
                    'cdn_url' => 'https://example.rocketcdn.me',
                ],
            ],
        ],
        'expected' => [
            'redirect_url'     => '/wp-admin/options-general.php?page=wprocket#page_cdn',
            'token_stored'     => false,
            'expects_redirect' => true,
        ],
    ],

    'shouldBailOutWhenTokenLengthInvalid' => [
        'config'   => [
            'parameter_set' => true,
            'user_role'     => 'administrator',
            'source'        => 'banner_cta',
            'user_data'     => [
                'rocketcdn' => [
                    'cdn_token'            => 'short_token',
                    'cdn_url'              => 'https://example.rocketcdn.me',
                    'rocketcdn_website_id' => 12345,
                ],
            ],
        ],
        'expected' => [
            'redirect_url'     => '/wp-admin/options-general.php?page=wprocket#page_cdn',
            'token_stored'     => false,
            'expects_redirect' => true,
        ],
    ],

    'shouldActivateSubscriptionAndEnableCDN' => [
        'config'   => [
            'parameter_set' => true,
            'user_role'     => 'administrator',
            'source'        => 'banner_cta',
            'user_data'     => [
                'rocketcdn' => [
                    'cdn_token'            => '1234567890123456789012345678901234567890',
                    'cdn_url'              => 'https://example.rocketcdn.me',
                    'rocketcdn_website_id' => 12345,
                ],
            ],
            'api_activation_success' => true,
            'api_subscription_data'  => [
                'subscription_status'           => 'running',
                'subscription_next_date_update' => '+30 days',
                'is_active'                     => true,
                'cdn_url'                       => 'https://example.rocketcdn.me',
            ],
        ],
        'expected' => [
            'redirect_url'     => '/wp-admin/options-general.php?page=wprocket#page_cdn',
            'tracked_source'   => 'banner_cta',
            'token_value'      => '1234567890123456789012345678901234567890',
            'cdn_enabled'      => true,
            'expects_redirect' => true,
        ],
    ],

    // Regression lock: a failed activate_subscription() API call (e.g. a 500 from RocketCDN)
    // must not enable the CDN - only a confirmed activation may do that. Doesn't assert
    // token_stored: false here - maybe_refresh_rocketcdn_details() (hooked on
    // set_transient_wp_rocket_customer_data, fired by this test's own set_transient() call
    // below) auto-saves the token whenever none is set yet, independently of whether
    // activation itself succeeds. cdn_enabled is the actual signal for this code path,
    // since enable() only runs from the activation-success branch.
    'shouldNotEnableCdnWhenActivationApiFails' => [
        'config'   => [
            'parameter_set' => true,
            'user_role'     => 'administrator',
            'source'        => 'banner_cta',
            'user_data'     => [
                'rocketcdn' => [
                    'cdn_token'            => '1234567890123456789012345678901234567890',
                    'cdn_url'              => 'https://example.rocketcdn.me',
                    'rocketcdn_website_id' => 12345,
                ],
            ],
            'api_activation_success' => false,
        ],
        'expected' => [
            'redirect_url'     => '/wp-admin/options-general.php?page=wprocket#page_cdn',
            'cdn_enabled'      => false,
            'expects_redirect' => true,
        ],
    ],

    // Task 8.2: purchasing Pro from the Dashboard while "Other CDN" (byocdn) was
    // previously selected must force cdn_type back to rocketcdn so the live-resolved
    // state actually becomes Pro, instead of silently staying on byocdn.
    'shouldForceCdnTypeToRocketcdnWhenPreviouslyByocdn' => [
        'config'   => [
            'parameter_set'   => true,
            'user_role'       => 'administrator',
            'source'          => 'dashboard_upgrade',
            'initial_cdn_type' => 'byocdn',
            'user_data'       => [
                'rocketcdn' => [
                    'cdn_token'            => '1234567890123456789012345678901234567890',
                    'cdn_url'              => 'https://example.rocketcdn.me',
                    'rocketcdn_website_id' => 12345,
                ],
            ],
            'api_activation_success' => true,
            'api_subscription_data'  => [
                'subscription_status'           => 'running',
                'subscription_next_date_update' => '+30 days',
                'is_active'                     => true,
                'cdn_url'                       => 'https://example.rocketcdn.me',
            ],
        ],
        'expected' => [
            'redirect_url'     => '/wp-admin/options-general.php?page=wprocket#page_cdn',
            'tracked_source'   => 'dashboard_upgrade',
            'token_value'      => '1234567890123456789012345678901234567890',
            'cdn_enabled'      => true,
            'cdn_url'          => 'https://example.rocketcdn.me',
            'expects_redirect' => true,
            'cdn_type'         => 'rocketcdn',
        ],
    ],

    // Regression lock: a successful checkout must never clear/truncate the RocketCDN
    // free page-list table — only cdn/cdn_type options change.
    'shouldPreservePageListRowCountOnSuccessfulCheckout' => [
        'config'   => [
            'parameter_set'  => true,
            'user_role'      => 'administrator',
            'prefill_pages'  => 2,
            'user_data'      => [
                'rocketcdn' => [
                    'cdn_token'            => '1234567890123456789012345678901234567890',
                    'cdn_url'              => 'https://example.rocketcdn.me',
                    'rocketcdn_website_id' => 12345,
                ],
            ],
            'api_activation_success' => true,
            'api_subscription_data'  => [
                'subscription_status'           => 'running',
                'subscription_next_date_update' => '+30 days',
                'is_active'                     => true,
                'cdn_url'                       => 'https://example.rocketcdn.me',
            ],
        ],
        'expected' => [
            'token_value'          => '1234567890123456789012345678901234567890',
            'cdn_enabled'          => true,
            'cdn_url'              => 'https://example.rocketcdn.me',
            'expects_redirect'     => true,
            'page_count_unchanged' => true,
        ],
    ],
];
