<?php

return [
	'test_data' => [
		'testShouldRewriteInternalURLsToCDN' => [
			'config'   => [
				'cdn_type'            => 'byocdn',
				'subscription_status' => 'running',
				'cdn_cnames'          => [ 'cdn.example.org' ],
				'rewrite_filter'      => true,
				'css'                 => 'url("navigation.css")
			url(../../../fa-icon.woff)
			url(   "/navigation.css    " )
			url(\'http://google.com/image.jpg\')
			url(\'http://example.org/image.jpg\')
			url(\'    http://example.org/image.jpg\'    )
			url(http://example.org/test.gif)
			url(     http://example.org/image.png )
			url(data:image/gif;base64,R0lGODlhEAAQAMQAAORHHOVSKudfOulrSOp3WOyDZu6QdvCchPGolfO0o/XBs/fNwfjZ0frl3/zy7////wAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAACH5BAkAABAALAAAAAAQABAAAAVVICSOZGlCQAosJ6mu7fiyZeKqNKToQGDsM8hBADgUXoGAiqhSvp5QAnQKGIgUhwFUYLCVDFCrKUE1lBavAViFIDlTImbKC5Gm2hB0SlBCBMQiB0UjIQA7)',
			],
			'expected' => [
				'css' => 'url("navigation.css")
			url(../../../fa-icon.woff)
			url(   "/navigation.css    " )
			url(\'http://google.com/image.jpg\')
			url(\'http://cdn.example.org/image.jpg\')
			url(\'    http://cdn.example.org/image.jpg\'    )
			url(http://cdn.example.org/test.gif)
			url(     http://cdn.example.org/image.png )
			url(data:image/gif;base64,R0lGODlhEAAQAMQAAORHHOVSKudfOulrSOp3WOyDZu6QdvCchPGolfO0o/XBs/fNwfjZ0frl3/zy7////wAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAACH5BAkAABAALAAAAAAQABAAAAVVICSOZGlCQAosJ6mu7fiyZeKqNKToQGDsM8hBADgUXoGAiqhSvp5QAnQKGIgUhwFUYLCVDFCrKUE1lBavAViFIDlTImbKC5Gm2hB0SlBCBMQiB0UjIQA7)',
			],
		],
		'testShouldRewriteForCustomCdnWithoutActiveSubscription' => [
			'config'   => [
				'cdn_type'            => 'byocdn',
				'subscription_status' => 'cancelled',
				'cdn_cnames'          => [ 'cdn.example.org' ],
				'rewrite_filter'      => true,
				'css'                 => 'a{background:url(http://example.org/image.png)}',
			],
			'expected' => [
				'css' => 'a{background:url(http://cdn.example.org/image.png)}',
			],
		],
		'testShouldRewriteSelfHostedFontForCustomCdnWithoutActiveSubscription' => [
			'config'   => [
				'cdn_type'            => 'byocdn',
				'subscription_status' => 'cancelled',
				'cdn_cnames'          => [ 'cdn.example.org' ],
				'rewrite_filter'      => true,
				'css'                 => '@font-face{font-family:Roboto;src:url(http://example.org/wp-content/cache/fonts/1/google-fonts/fonts/s/roboto/v1/roboto.woff2) format(\'woff2\')}',
			],
			'expected' => [
				'css' => '@font-face{font-family:Roboto;src:url(http://cdn.example.org/wp-content/cache/fonts/1/google-fonts/fonts/s/roboto/v1/roboto.woff2) format(\'woff2\')}',
			],
		],
		'testShouldReturnOriginalWhenNoCnameIsSaved' => [
			'config'   => [
				'cdn_type'            => 'byocdn',
				'subscription_status' => 'cancelled',
				'cdn_cnames'          => [],
				'rewrite_filter'      => true,
				'css'                 => 'a{background:url(http://example.org/image.png)}',
			],
			'expected' => [
				'css' => 'a{background:url(http://example.org/image.png)}',
			],
		],
		'testShouldReturnOriginalWhenFilterIsFalse' => [
			'config'   => [
				'cdn_type'            => 'byocdn',
				'subscription_status' => 'running',
				'cdn_cnames'          => [ 'cdn.example.org' ],
				'rewrite_filter'      => false,
				'css'                 => 'a{background:url(http://example.org/image.png)}',
			],
			'expected' => [
				'css' => 'a{background:url(http://example.org/image.png)}',
			],
		],
		'testShouldReturnOriginalForRocketcdnWithoutActiveSubscription' => [
			'config'   => [
				'cdn_type'            => 'rocketcdn',
				'subscription_status' => 'cancelled',
				'cdn_cnames'          => [ 'cdn.example.org' ],
				'rewrite_filter'      => true,
				'css'                 => 'a{background:url(http://example.org/image.png)}',
			],
			'expected' => [
				'css' => 'a{background:url(http://example.org/image.png)}',
			],
		],
		'testShouldRewriteToHostingCnameWithoutActiveSubscription' => [
			'config'   => [
				'cdn_type'            => 'rocketcdn',
				'subscription_status' => 'cancelled',
				'cdn_cnames'          => [],
				'hosting_cnames'      => [ 'hosting-cdn.example.org' ],
				'rewrite_filter'      => true,
				'css'                 => 'a{background:url(http://example.org/image.png)}',
			],
			'expected' => [
				'css' => 'a{background:url(http://hosting-cdn.example.org/image.png)}',
			],
		],
		'testShouldRewriteToRocketcdnUrlWithActiveSubscription' => [
			'config'   => [
				'cdn_type'            => 'rocketcdn',
				'subscription_status' => 'running',
				'cdn_cnames'          => [ 'cdn.example.org' ],
				'rewrite_filter'      => true,
				'css'                 => 'a{background:url(http://example.org/image.png)}',
			],
			'expected' => [
				'css' => 'a{background:url(http://rocketcdn.example.org/image.png)}',
			],
		],
	],
];
