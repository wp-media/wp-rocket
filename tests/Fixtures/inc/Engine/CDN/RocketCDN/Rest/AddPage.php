<?php

return [
	'shouldAddValidPostPageAndReturnUpdatedList' => [
		'config'   => [
			'url'            => 'post_url',
			'prefill_count'  => 0,
			'add_first'      => false,
			'unauthenticated' => false,
		],
		'expected' => [
			'count' => 1,
			'limit' => 3,
			'url'   => true,
		],
	],
	'shouldAddHomepageUrlViaAddPage'             => [
		'config'   => [
			'url'            => 'homepage',
			'prefill_count'  => 0,
			'add_first'      => false,
			'unauthenticated' => false,
		],
		'expected' => [
			'count' => 1,
			'url'   => true,
		],
	],
	'shouldRejectExternalUrl'                    => [
		'config'   => [
			'url'            => 'https://external-site.com/page',
			'prefill_count'  => 0,
			'add_first'      => false,
			'unauthenticated' => false,
		],
		'expected' => [
			'code'   => 'rocketcdn_url_not_found',
			'status' => 400,
		],
	],
	'shouldRejectNonExistentPageOnSite'          => [
		'config'   => [
			'url'            => 'http://example.org/this-page-does-not-exist',
			'prefill_count'  => 0,
			'add_first'      => false,
			'unauthenticated' => false,
		],
		'expected' => [
			'code'   => 'rocketcdn_url_not_found',
			'status' => 400,
		],
	],
	'shouldRejectDuplicateUrl'                   => [
		'config'   => [
			'url'            => 'post_url',
			'prefill_count'  => 0,
			'add_first'      => true,
			'unauthenticated' => false,
		],
		'expected' => [
			'code'   => 'rocketcdn_page_already_exists',
			'status' => 409,
		],
	],
	'shouldRejectWhenFreeTierLimitReached'       => [
		'config'   => [
			'url'            => 'post_url',
			'prefill_count'  => 3,
			'add_first'      => false,
			'unauthenticated' => false,
		],
		'expected' => [
			'code'   => 'rocketcdn_page_limit_reached',
			'status' => 400,
		],
	],
	'shouldReturnForbiddenWhenUnauthenticated'   => [
		'config'   => [
			'url'            => 'post_url',
			'prefill_count'  => 0,
			'add_first'      => false,
			'unauthenticated' => true,
		],
		'expected' => [
			'code' => 'rest_forbidden',
		],
	],
	'shouldAutoActivateFreeWhenNothingActive'    => [
		'config'   => [
			'url'              => 'post_url',
			'prefill_count'    => 0,
			'add_first'        => false,
			'unauthenticated'  => false,
			'initial_cdn_state' => 'nothing',
		],
		'expected' => [
			'count'          => 1,
			'free_activated' => true,
			'cdn_state'      => 'rocketcdn_free',
		],
	],
	'shouldActivateFreeWhenAnotherModeActiveAndFirstPage' => [
		'config'   => [
			'url'               => 'post_url',
			'prefill_count'     => 0,
			'add_first'         => false,
			'unauthenticated'   => false,
			'initial_cdn_state' => 'byocdn',
		],
		'expected' => [
			'count'          => 1,
			'free_activated' => true,
			'cdn_state'      => 'rocketcdn_free',
		],
	],
	'shouldAddPageWithoutActivatingWhenPagesAlreadyExistAndAnotherModeActive' => [
		'config'   => [
			'url'               => 'post_url',
			'prefill_count'     => 1,
			'add_first'         => false,
			'unauthenticated'   => false,
			'initial_cdn_state' => 'byocdn',
		],
		'expected' => [
			'count'          => 2,
			'free_activated' => false,
		],
	],
	'shouldNotReactivateWhenFreeAlreadyActive'   => [
		'config'   => [
			'url'              => 'post_url',
			'prefill_count'    => 0,
			'add_first'        => false,
			'unauthenticated'  => false,
			'initial_cdn_state' => 'rocketcdn_free',
		],
		'expected' => [
			'count'          => 1,
			'free_activated' => false,
		],
	],
	'shouldRejectArrayUrl'                                => [
		'config'   => [
			'raw_url_param'   => true,
			'url'             => [ 'https://example.org/page' ],
			'prefill_count'   => 0,
			'add_first'       => false,
			'unauthenticated' => false,
		],
		'expected' => [
			'code'   => 'rest_invalid_param',
			'status' => 400,
		],
	],
	'shouldRejectIntegerUrl'                              => [
		'config'   => [
			'raw_url_param'   => true,
			'url'             => 12345,
			'prefill_count'   => 0,
			'add_first'       => false,
			'unauthenticated' => false,
		],
		'expected' => [
			'code'   => 'rest_invalid_param',
			'status' => 400,
		],
	],
	'shouldRejectActivationWhenResellerLicenseBanned' => [
		'config'   => [
			'url'             => 'post_url',
			'prefill_count'   => 0,
			'add_first'       => false,
			'unauthenticated' => false,
			'user'            => [
				'is_reseller' => true,
				'is_revoked'  => true,
				'ban_reason'  => 'BANNED_WEBSITE',
			],
		],
		'expected' => [
			'code'   => 'cdn_mode_forced_off',
			'status' => 403,
		],
	],
];
