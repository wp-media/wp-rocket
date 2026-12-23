<?php

return [
    'testShouldReturnNewArrayWithOneDotComCDNEnabled' => [
        'config' => [
	        'onecom_performance_plugin_enabled' => true,
            'cname' => null,
            'oc_cdn_enabled' => true,
            'domain' => 'example.com',
        ],
        'expected' => [
            'return' => [
                'usercontent.one/wp/www.example.com',
            ],
        ],
    ],
    'testShouldReturnNullWithOneDotComCDNDisabled' => [
	    'config' => [
		    'onecom_performance_plugin_enabled' => true,
		    'cname' => null,
		    'oc_cdn_enabled' => false,
		    'domain' => 'example.com',
	    ],
	    'expected' => [
		    'return' => null,
	    ],
    ],
    'testShouldReturnNullWithOneDotComCDNEnabledAndPluginDisabled' => [
	    'config' => [
		    'onecom_performance_plugin_enabled' => false,
		    'cname' => null,
		    'oc_cdn_enabled' => true,
		    'domain' => 'example.com',
	    ],
	    'expected' => [
		    'return' => null,
	    ],
    ],
	'testShouldReturnExpectedWhenLegacyWwwHost' => [
		'config'   => [
			'onecom_performance_plugin_enabled' => true,
			'cname'                             => null,
			'oc_cdn_enabled'                    => true,
			'cluster_id'                        => null,
			'domain'                            => 'mysite.com',
			'host'                              => 'mysite.com',
			'multisite'                         => false,
		],
		'expected' => [
			'return' => [ 'usercontent.one/wp/www.mysite.com' ],
		],
	],
	'testShouldReturnExpectedWhenLegacySubdomainHost' => [
		'config'   => [
			'onecom_performance_plugin_enabled' => true,
			'cname'                             => null,
			'oc_cdn_enabled'                    => true,
			'cluster_id'                        => null,
			'domain'                            => 'mysite.com',
			'host'                              => 'test.mysite.com',
			'multisite'                         => false,
		],
		'expected' => [
			'return' => [ 'usercontent.one/wp/test.mysite.com' ],
		],
	],
	'testShouldReturnExpectedWhenLegacyUppercaseHostIsUnchanged' => [
		'config'   => [
			'onecom_performance_plugin_enabled' => true,
			'cname'                             => null,
			'oc_cdn_enabled'                    => true,
			'cluster_id'                        => null,
			'domain'                            => 'mysite.com',
			'host'                              => 'WWW.MySite.com',
			'multisite'                         => false,
		],
		'expected' => [
			'return' => [ 'usercontent.one/wp/WWW.MySite.com' ],
		],
	],
	'testShouldReturnExpectedWhenLegacyEmptyClusterId' => [
		'config'   => [
			'onecom_performance_plugin_enabled' => true,
			'cname'                             => null,
			'oc_cdn_enabled'                    => true,
			'cluster_id'                        => '',
			'domain'                            => 'mysite.com',
			'host'                              => 'test.mysite.com',
			'multisite'                         => false,
		],
		'expected' => [
			'return' => [ 'usercontent.one/wp/test.mysite.com' ],
		],
	],
	'testShouldReturnExpectedWhenOneHopWww' => [
		'config'   => [
			'onecom_performance_plugin_enabled' => true,
			'cname'                             => null,
			'oc_cdn_enabled'                    => true,
			'cluster_id'                        => 'c1',
			'domain'                            => 'mysite.com',
			'host'                              => 'www.mysite.com',
			'multisite'                         => false,
		],
		'expected' => [
			'return' => [ 'www-static.mysite.com' ],
		],
	],
	'testShouldReturnExpectedWhenOneHopTestSubdomain' => [
		'config'   => [
			'onecom_performance_plugin_enabled' => true,
			'cname'                             => null,
			'oc_cdn_enabled'                    => true,
			'cluster_id'                        => 'c1',
			'domain'                            => 'mysite.com',
			'host'                              => 'test.mysite.com',
			'multisite'                         => false,
		],
		'expected' => [
			'return' => [ 'test-static.mysite.com' ],
		],
	],
	'testShouldReturnExpectedWhenOneHopUppercaseHost' => [
		'config'   => [
			'onecom_performance_plugin_enabled' => true,
			'cname'                             => null,
			'oc_cdn_enabled'                    => true,
			'cluster_id'                        => 'c1',
			'domain'                            => 'mysite.com',
			'host'                              => 'WWW.MySite.com',
			'multisite'                         => false,
		],
		'expected' => [
			'return' => [ 'www-static.mysite.com' ],
		],
	],
	'testShouldReturnExpectedWhenOneHopBareDomain' => [
		'config'   => [
			'onecom_performance_plugin_enabled' => true,
			'cname'                             => null,
			'oc_cdn_enabled'                    => true,
			'cluster_id'                        => 'c1',
			'domain'                            => 'mysite.com',
			'host'                              => 'mysite.com',
			'multisite'                         => false,
		],
		'expected' => [
			'return' => [ '' ],
		],
	],
	'testShouldReturnExpectedWhenOneHopMultisite' => [
		'config'   => [
			'onecom_performance_plugin_enabled' => true,
			'cname'                             => null,
			'oc_cdn_enabled'                    => true,
			'cluster_id'                        => 'c1',
			'domain'                            => 'mysite.com',
			'host'                              => 'www.mysite.com',
			'multisite'                         => true,
		],
		'expected' => [
			'return' => [ '' ],
		],
	],
	'testShouldReturnExpectedWhenOneHopMultiLevel' => [
		'config'   => [
			'onecom_performance_plugin_enabled' => true,
			'cname'                             => null,
			'oc_cdn_enabled'                    => true,
			'cluster_id'                        => 'c1',
			'domain'                            => 'mysite.com',
			'host'                              => 'a.b.mysite.com',
			'multisite'                         => false,
		],
		'expected' => [
			'return' => [ '' ],
		],
	],
	'testShouldReturnExpectedWhenOneHopUnrelatedHost' => [
		'config'   => [
			'onecom_performance_plugin_enabled' => true,
			'cname'                             => null,
			'oc_cdn_enabled'                    => true,
			'cluster_id'                        => 'c1',
			'domain'                            => 'mysite.com',
			'host'                              => 'evilmysite.com',
			'multisite'                         => false,
		],
		'expected' => [
			'return' => [ '' ],
		],
	],
	'testShouldReturnExpectedWhenOneHopSlashInHost' => [
		'config'   => [
			'onecom_performance_plugin_enabled' => true,
			'cname'                             => null,
			'oc_cdn_enabled'                    => true,
			'cluster_id'                        => 'c1',
			'domain'                            => 'mysite.com',
			'host'                              => 'evil.com/a.mysite.com',
			'multisite'                         => false,
		],
		'expected' => [
			'return' => [ '' ],
		],
	],
	'testShouldReturnExpectedWhenOneHopAtSignInHost' => [
		'config'   => [
			'onecom_performance_plugin_enabled' => true,
			'cname'                             => null,
			'oc_cdn_enabled'                    => true,
			'cluster_id'                        => 'c1',
			'domain'                            => 'mysite.com',
			'host'                              => 'x@evil.com.mysite.com',
			'multisite'                         => false,
		],
		'expected' => [
			'return' => [ '' ],
		],
	],
	'testShouldReturnExpectedWhenOneHopHashInLabel' => [
		'config'   => [
			'onecom_performance_plugin_enabled' => true,
			'cname'                             => null,
			'oc_cdn_enabled'                    => true,
			'cluster_id'                        => 'c1',
			'domain'                            => 'mysite.com',
			'host'                              => 'a#.mysite.com',
			'multisite'                         => false,
		],
		'expected' => [
			'return' => [ '' ],
		],
	],
	'testShouldReturnExpectedWhenOneHopEmptyLabel' => [
		'config'   => [
			'onecom_performance_plugin_enabled' => true,
			'cname'                             => null,
			'oc_cdn_enabled'                    => true,
			'cluster_id'                        => 'c1',
			'domain'                            => 'mysite.com',
			'host'                              => '.mysite.com',
			'multisite'                         => false,
		],
		'expected' => [
			'return' => [ '' ],
		],
	],
	'testShouldReturnExpectedWhenOneHopHostWithPort' => [
		'config'   => [
			'onecom_performance_plugin_enabled' => true,
			'cname'                             => null,
			'oc_cdn_enabled'                    => true,
			'cluster_id'                        => 'c1',
			'domain'                            => 'mysite.com',
			'host'                              => 'www.mysite.com:8080',
			'multisite'                         => false,
		],
		'expected' => [
			'return' => [ '' ],
		],
	],
	'testShouldReturnExpectedWhenOneHopTrailingDotHost' => [
		'config'   => [
			'onecom_performance_plugin_enabled' => true,
			'cname'                             => null,
			'oc_cdn_enabled'                    => true,
			'cluster_id'                        => 'c1',
			'domain'                            => 'mysite.com',
			'host'                              => 'www.mysite.com.',
			'multisite'                         => false,
		],
		'expected' => [
			'return' => [ '' ],
		],
	],
	'testShouldReturnExpectedWhenOneHopNewlineEndingLabel' => [
		'config'   => [
			'onecom_performance_plugin_enabled' => true,
			'cname'                             => null,
			'oc_cdn_enabled'                    => true,
			'cluster_id'                        => 'c1',
			'domain'                            => 'mysite.com',
			'host'                              => "www\n.mysite.com",
			'multisite'                         => false,
		],
		'expected' => [
			'return' => [ '' ],
		],
	],
	'testShouldReturnExpectedWhenOneHopNewlineInsideLabel' => [
		'config'   => [
			'onecom_performance_plugin_enabled' => true,
			'cname'                             => null,
			'oc_cdn_enabled'                    => true,
			'cluster_id'                        => 'c1',
			'domain'                            => 'mysite.com',
			'host'                              => "ww\nw.mysite.com",
			'multisite'                         => false,
		],
		'expected' => [
			'return' => [ '' ],
		],
	],
	'testShouldReturnExpectedWhenOneHopLabelOf63CharsIsAccepted' => [
		'config'   => [
			'onecom_performance_plugin_enabled' => true,
			'cname'                             => null,
			'oc_cdn_enabled'                    => true,
			'cluster_id'                        => 'c1',
			'domain'                            => 'mysite.com',
			'host'                              => 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa.mysite.com',
			'multisite'                         => false,
		],
		'expected' => [
			'return' => [ 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa-static.mysite.com' ],
		],
	],
	'testShouldReturnExpectedWhenOneHopLabelOf64CharsIsRejected' => [
		'config'   => [
			'onecom_performance_plugin_enabled' => true,
			'cname'                             => null,
			'oc_cdn_enabled'                    => true,
			'cluster_id'                        => 'c1',
			'domain'                            => 'mysite.com',
			'host'                              => 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa.mysite.com',
			'multisite'                         => false,
		],
		'expected' => [
			'return' => [ '' ],
		],
	],
	'testShouldReturnExpectedWhenOneHopLeadingHyphenLabel' => [
		'config'   => [
			'onecom_performance_plugin_enabled' => true,
			'cname'                             => null,
			'oc_cdn_enabled'                    => true,
			'cluster_id'                        => 'c1',
			'domain'                            => 'mysite.com',
			'host'                              => '-www.mysite.com',
			'multisite'                         => false,
		],
		'expected' => [
			'return' => [ '' ],
		],
	],
	'testShouldReturnExpectedWhenOneHopTrailingHyphenLabel' => [
		'config'   => [
			'onecom_performance_plugin_enabled' => true,
			'cname'                             => null,
			'oc_cdn_enabled'                    => true,
			'cluster_id'                        => 'c1',
			'domain'                            => 'mysite.com',
			'host'                              => 'www-.mysite.com',
			'multisite'                         => false,
		],
		'expected' => [
			'return' => [ '' ],
		],
	],
	'testShouldReturnExpectedWhenOneHopMissingDomain' => [
		'config'   => [
			'onecom_performance_plugin_enabled' => true,
			'cname'                             => null,
			'oc_cdn_enabled'                    => true,
			'cluster_id'                        => 'c1',
			'domain'                            => null,
			'host'                              => 'www.mysite.com',
			'multisite'                         => false,
		],
		'expected' => [
			'return' => [ '' ],
		],
	],
	'testShouldReturnExpectedWhenOneHopMissingHost' => [
		'config'   => [
			'onecom_performance_plugin_enabled' => true,
			'cname'                             => null,
			'oc_cdn_enabled'                    => true,
			'cluster_id'                        => 'c1',
			'domain'                            => 'mysite.com',
			'host'                              => null,
			'multisite'                         => false,
		],
		'expected' => [
			'return' => [ '' ],
		],
	],
	'testShouldReturnExpectedWhenLegacyMissingDomain' => [
		'config'   => [
			'onecom_performance_plugin_enabled' => true,
			'cname'                             => null,
			'oc_cdn_enabled'                    => true,
			'cluster_id'                        => null,
			'domain'                            => null,
			'host'                              => 'www.mysite.com',
			'multisite'                         => false,
		],
		'expected' => [
			'return' => [ '' ],
		],
	],
	'testShouldReturnExpectedWhenLegacyMissingHost' => [
		'config'   => [
			'onecom_performance_plugin_enabled' => true,
			'cname'                             => null,
			'oc_cdn_enabled'                    => true,
			'cluster_id'                        => null,
			'domain'                            => 'mysite.com',
			'host'                              => null,
			'multisite'                         => false,
		],
		'expected' => [
			'return' => [ '' ],
		],
	],
];
