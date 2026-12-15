<?php

$page = '<html><head><title>Test</title>'
	. '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto">'
	. '<link rel="stylesheet" href="http://example.org/wp-content/themes/theme/style.css?ver=1">'
	. '<link rel="stylesheet" href="https://other-css.example/remote.css">'
	. '<script src="https://scripts.example/app.js"></script>'
	. '<script>var data = {"url":"https:\/\/inline-script.example\/x.js"}; document.write(\'<img src="https://js-written.example/a.jpg">\');</script>'
	. '<style>@font-face{src:url("https://inline-css.example/font.woff2")}</style>'
	. '</head><body>'
	. '<!-- <img src="https://commented.example/a.jpg"> -->'
	. '<img src="https://images.example/hero.jpg" srcset="https://srcset.example/a.jpg 1x, https://srcset2.example/b.jpg 2x">'
	. '<div style="background-image:url(\'https://inline-style.example/bg.jpg\')"></div>'
	. '<img data-lazy-src="https://lazy.example/a.jpg">'
	. '<iframe src="//protocol-relative.example/embed"></iframe>'
	. '<a href="https://link.example/page">https://text.example/page</a>'
	. '</body></html>';

$big_css = function ( $host, $size ) {
	$css = '@font-face{src:url(https://' . $host . '/font.woff2)}';

	return $css . str_repeat( ' ', $size - strlen( $css ) );
};

$three_stylesheets = '<html><head>'
	. '<link rel="stylesheet" href="http://example.org/wp-content/a.css">'
	. '<link rel="stylesheet" href="http://example.org/wp-content/b.css">'
	. '<link rel="stylesheet" href="http://example.org/wp-content/c.css">'
	. '</head></html>';

$small_stylesheets = [
	'/var/www/wp-content/a.css' => '@font-face{src:url(https://host-a.example/font.woff2)}',
	'/var/www/wp-content/b.css' => '@font-face{src:url(https://host-b.example/font.woff2)}',
	'/var/www/wp-content/c.css' => '@font-face{src:url(https://host-c.example/font.woff2)}',
];

// 35 small stylesheets, over the default limit of 30: only the last one references a host.
$many_stylesheets_html = '<html><head>';
$many_stylesheets      = [];

for ( $i = 1; $i <= 35; $i++ ) {
	$many_stylesheets_html .= '<link rel="stylesheet" href="http://example.org/wp-content/s' . $i . '.css">';
	$many_stylesheets[ '/var/www/wp-content/s' . $i . '.css' ] = 35 === $i ? '@font-face{src:url(https://host-35.example/font.woff2)}' : '.a{color:red}';
}

$many_stylesheets_html .= '</head></html>';

$stylesheets = [
	'/var/www/wp-content/themes/theme/style.css' => '@font-face{src:url(https://local-css.example/font.woff2) format("woff2"),url(fonts/relative.woff)}',
];

return [
	'testShouldAllowRelativeUrl'                               => [
		'config'   => [
			'url' => 'wp-content/themes/theme/font.woff2',
		],
		'expected' => true,
	],
	'testShouldAllowRootRelativeUrl'                           => [
		'config'   => [
			'url' => '/wp-content/uploads/hero.jpg',
		],
		'expected' => true,
	],
	'testShouldRejectEmptyUrl'                                 => [
		'config'   => [
			'url' => '',
		],
		'expected' => false,
	],
	'testShouldRejectNonStringUrl'                             => [
		'config'   => [
			'url' => [ 'https://example.org/a.jpg' ],
		],
		'expected' => false,
	],
	'testShouldRejectOtherSchemesWithoutHost'                  => [
		'config'   => [
			'url' => 'javascript:alert(1)',
		],
		'expected' => false,
	],
	'testShouldAllowSiteHost'                                  => [
		'config'   => [
			'url' => 'https://example.org/wp-content/themes/theme/font.woff2',
		],
		'expected' => true,
	],
	'testShouldAllowSiteHostCaseInsensitive'                   => [
		'config'   => [
			'url' => 'https://EXAMPLE.org/font.woff2',
		],
		'expected' => true,
	],
	'testShouldAllowCdnHost'                                   => [
		'config'   => [
			'cdn' => [ 'cdn.example.net' ],
			'url' => 'https://cdn.example.net/wp-content/uploads/hero.jpg',
		],
		'expected' => true,
	],
	'testShouldRejectHostThePageDoesNotUse'                    => [
		'config'   => [
			'html' => $page,
			'url'  => 'https://attacker.example/x.woff2',
		],
		'expected' => false,
	],
	'testShouldRejectProtocolRelativeHostThePageDoesNotUse'    => [
		'config'   => [
			'html' => $page,
			'url'  => '//attacker.example/x.woff2',
		],
		'expected' => false,
	],
	'testShouldRejectSubdomainOfAllowedHost'                   => [
		'config'   => [
			'html' => $page,
			'url'  => 'https://evil.images.example/hero.jpg',
		],
		'expected' => false,
	],
	'testShouldRejectAnyHostWhenNoHtml'                        => [
		'config'   => [
			'url' => 'https://images.example/hero.jpg',
		],
		'expected' => false,
	],
	'testShouldAllowImgSrcHost'                                => [
		'config'   => [
			'html' => $page,
			'url'  => 'https://images.example/other.jpg',
		],
		'expected' => true,
	],
	'testShouldAllowEverySrcsetHost'                           => [
		'config'   => [
			'html' => $page,
			'url'  => 'https://srcset2.example/c.jpg',
		],
		'expected' => true,
	],
	'testShouldAllowScriptSrcHost'                             => [
		'config'   => [
			'html' => $page,
			'url'  => 'https://scripts.example',
		],
		'expected' => true,
	],
	'testShouldAllowProtocolRelativeIframeHost'                => [
		'config'   => [
			'html' => $page,
			'url'  => 'https://protocol-relative.example',
		],
		'expected' => true,
	],
	'testShouldAllowLazyloadAttributeHost'                     => [
		'config'   => [
			'html' => $page,
			'url'  => 'https://lazy.example/a.jpg',
		],
		'expected' => true,
	],
	'testShouldAllowInlineStyleAttributeHost'                  => [
		'config'   => [
			'html' => $page,
			'url'  => 'https://inline-style.example/bg.jpg',
		],
		'expected' => true,
	],
	'testShouldAllowStyleBlockHost'                            => [
		'config'   => [
			'html' => $page,
			'url'  => 'https://inline-css.example/font.woff2',
		],
		'expected' => true,
	],
	'testShouldAllowStylesheetHost'                            => [
		'config'   => [
			'html' => $page,
			'url'  => 'https://fonts.googleapis.com',
		],
		'expected' => true,
	],
	'testShouldAllowGstaticWhenPageUsesGoogleFonts'            => [
		'config'   => [
			'html' => $page,
			'url'  => 'https://fonts.gstatic.com/s/roboto/v30/a.woff2',
		],
		'expected' => true,
	],
	'testShouldRejectGstaticWhenPageDoesNotUseGoogleFonts'     => [
		'config'   => [
			'html' => '<html><head><title>Test</title></head><body></body></html>',
			'url'  => 'https://fonts.gstatic.com/s/roboto/v30/a.woff2',
		],
		'expected' => false,
	],
	'testShouldAllowHostFromLocalStylesheet'                   => [
		'config'   => [
			'html'        => $page,
			'stylesheets' => $stylesheets,
			'url'         => 'https://local-css.example/font.woff2',
		],
		'expected' => true,
	],
	'testShouldRejectHostOnlyInLinkHref'                       => [
		'config'   => [
			'html' => $page,
			'url'  => 'https://link.example/a.jpg',
		],
		'expected' => false,
	],
	'testShouldRejectHostOnlyInText'                           => [
		'config'   => [
			'html' => $page,
			'url'  => 'https://text.example/a.jpg',
		],
		'expected' => false,
	],
	'testShouldRejectHostOnlyInInlineScript'                   => [
		'config'   => [
			'html' => $page,
			'url'  => 'https://inline-script.example/x.js',
		],
		'expected' => false,
	],
	'testShouldRejectHostOnlyInMarkupInsideInlineScript'       => [
		'config'   => [
			'html' => $page,
			'url'  => 'https://js-written.example/a.jpg',
		],
		'expected' => false,
	],
	'testShouldRejectHostOnlyInHtmlComment'                    => [
		'config'   => [
			'html' => $page,
			'url'  => 'https://commented.example/a.jpg',
		],
		'expected' => false,
	],
	'testShouldNotReadRemoteStylesheet'                        => [
		'config'   => [
			'html'        => $page,
			'stylesheets' => [
				'/var/www/remote.css' => '@font-face{src:url(https://remote-css.example/font.woff2)}',
			],
			'url'         => 'https://remote-css.example/font.woff2',
		],
		'expected' => false,
	],
	'testShouldNotReadStylesheetOutsideRoot'                   => [
		'config'   => [
			'html'        => '<html><head><link rel="stylesheet" href="http://example.org/../../etc/x.css"></head></html>',
			'stylesheets' => [
				'/var/www/../../etc/x.css' => '@font-face{src:url(https://outside.example/font.woff2)}',
			],
			'url'         => 'https://outside.example/font.woff2',
		],
		'expected' => false,
	],
	'testShouldAllowHostAddedByFilter'                         => [
		'config'   => [
			'html'   => $page,
			'filter' => [ 'fonts.example-provider.com' ],
			'url'    => 'https://fonts.example-provider.com/font.woff2',
		],
		'expected' => true,
	],
	'testShouldRejectBackslashAfterSlash'                      => [
		'config'   => [
			'url' => '/\\attacker.example/x.jpg',
		],
		'expected' => false,
	],
	'testShouldRejectDoubleBackslash'                          => [
		'config'   => [
			'url' => '\\\\attacker.example/x.jpg',
		],
		'expected' => false,
	],
	'testShouldRejectTabInRelativeUrl'                         => [
		'config'   => [
			'url' => "/\t/attacker.example/x.jpg",
		],
		'expected' => false,
	],
	'testShouldRejectNewlineInUrl'                             => [
		'config'   => [
			'url' => "https://example.org/\nx.jpg",
		],
		'expected' => false,
	],
	'testShouldRejectBackslashBeforeUserinfoOfAllowedHost'     => [
		'config'   => [
			'url' => 'https://attacker.example\\@example.org/x.jpg',
		],
		'expected' => false,
	],
	'testShouldRejectUrlWithLeadingWhitespace'                 => [
		'config'   => [
			'url' => ' //attacker.example/x.jpg',
		],
		'expected' => false,
	],
	'testShouldRejectSrcTextInsideAnotherAttribute'            => [
		'config'   => [
			'html' => '<html><body><img alt="x src=https://attacker.example/a.jpg" src="/a.jpg"></body></html>',
			'url'  => 'https://attacker.example/a.jpg',
		],
		'expected' => false,
	],
	'testShouldRejectSrcsetTextInsideSingleQuotedAttribute'    => [
		'config'   => [
			'html' => "<html><body><div data-title='y srcset=https://attacker.example/a.jpg 1x'></div></body></html>",
			'url'  => 'https://attacker.example/a.jpg',
		],
		'expected' => false,
	],
	'testShouldUseFirstOccurrenceOfDuplicateAttribute'         => [
		'config'   => [
			'html' => '<html><body><img src="/a.jpg" src="https://attacker.example/a.jpg"></body></html>',
			'url'  => 'https://attacker.example/a.jpg',
		],
		'expected' => false,
	],
	'testShouldAllowUnquotedSrcAfterQuotedAttribute'           => [
		'config'   => [
			'html' => '<html><body><img alt="a = b" src=https://unquoted.example/a.jpg></body></html>',
			'url'  => 'https://unquoted.example/a.jpg',
		],
		'expected' => true,
	],
	'testShouldRejectNonResourceLinkRel'                       => [
		'config'   => [
			'html' => '<html><head><link rel="alternate" href="https://alternate.example/feed"><link rel="me" href="https://me.example/"></head></html>',
			'url'  => 'https://alternate.example/x.woff2',
		],
		'expected' => false,
	],
	'testShouldAllowPreconnectLinkRel'                         => [
		'config'   => [
			'html' => '<html><head><link rel="preconnect" href="https://preconnect.example" crossorigin></head></html>',
			'url'  => 'https://preconnect.example',
		],
		'expected' => true,
	],
	'testShouldAllowUrlAddedByFilter'                          => [
		'config'   => [
			'html'   => $page,
			'filter' => [ 'https://fonts.url-provider.example/path/' ],
			'url'    => 'https://fonts.url-provider.example/font.woff2',
		],
		'expected' => true,
	],
	'testShouldNotReadStylesheetOverSizeLimit'                 => [
		'config'   => [
			'html'        => '<html><head><link rel="stylesheet" href="http://example.org/wp-content/a.css"></head></html>',
			'stylesheets' => [
				'/var/www/wp-content/a.css' => $big_css( 'too-big.example', 2097153 ),
			],
			'url'         => 'https://too-big.example/font.woff2',
		],
		'expected' => false,
	],
	'testShouldReadStylesheetsWithinTotalSizeLimit'            => [
		'config'   => [
			'html'        => $three_stylesheets,
			'stylesheets' => [
				'/var/www/wp-content/a.css' => $big_css( 'host-a.example', 2097152 ),
				'/var/www/wp-content/b.css' => $big_css( 'host-b.example', 2097152 ),
				'/var/www/wp-content/c.css' => $big_css( 'host-c.example', 2097152 ),
			],
			'url'         => 'https://host-b.example/font.woff2',
		],
		'expected' => true,
	],
	'testShouldNotReadStylesheetsOverTotalSizeLimit'           => [
		'config'   => [
			'html'        => $three_stylesheets,
			'stylesheets' => [
				'/var/www/wp-content/a.css' => $big_css( 'host-a.example', 2097152 ),
				'/var/www/wp-content/b.css' => $big_css( 'host-b.example', 2097152 ),
				'/var/www/wp-content/c.css' => $big_css( 'host-c.example', 2097152 ),
			],
			'url'         => 'https://host-c.example/font.woff2',
		],
		'expected' => false,
	],
	'testShouldRejectTripleSlash'                              => [
		'config'   => [
			'url' => '///attacker.example/a.woff2',
		],
		'expected' => false,
	],
	'testShouldRejectQuadrupleSlash'                           => [
		'config'   => [
			'url' => '////attacker.example/x.jpg',
		],
		'expected' => false,
	],
	'testShouldRejectNumericSlashReference'                    => [
		'config'   => [
			'url' => '/&#47;attacker.example/a.woff2',
		],
		'expected' => false,
	],
	'testShouldRejectNumericBackslashReference'                => [
		'config'   => [
			'url' => '/&#92;attacker.example/a.woff2',
		],
		'expected' => false,
	],
	'testShouldRejectHexSlashReference'                        => [
		'config'   => [
			'url' => '/&#x2f;attacker.example/a',
		],
		'expected' => false,
	],
	'testShouldRejectNumericTabReference'                      => [
		'config'   => [
			'url' => '/&#9;/attacker.example/x',
		],
		'expected' => false,
	],
	'testShouldRejectNumericReferenceWithoutSemicolon'         => [
		'config'   => [
			'url' => '/&#47attacker.example/a.woff2',
		],
		'expected' => false,
	],
	'testShouldRejectNamedSlashReference'                      => [
		'config'   => [
			'url' => '/&sol;attacker.example/a.woff2',
		],
		'expected' => false,
	],
	'testShouldAllowRawAmpersandInQueryString'                 => [
		'config'   => [
			'url' => 'https://example.org/a.jpg?w=100&h=50',
		],
		'expected' => true,
	],
	'testShouldRejectMarkupInsideLinkAttribute'                => [
		'config'   => [
			'html' => '<html><body><a href="/x" title="<img src=https://attacker.example/p.png">link</a></body></html>',
			'url'  => 'https://attacker.example/p.png',
		],
		'expected' => false,
	],
	'testShouldRejectMarkupInsideTextarea'                     => [
		'config'   => [
			'html' => '<html><body><textarea><img src=https://attacker.example/p.png></textarea></body></html>',
			'url'  => 'https://attacker.example/p.png',
		],
		'expected' => false,
	],
	'testShouldCollectAfterLargeInlineScript'                  => [
		'config'   => [
			'html' => '<html><body><script>' . str_repeat( 'var a = 1; ', 200000 ) . '</script><!--' . str_repeat( 'x', 1100000 ) . '--><img src="https://after-script.example/a.jpg"></body></html>',
			'url'  => 'https://after-script.example/a.jpg',
		],
		'expected' => true,
	],
	'testShouldAllowCdnZoneHost'                               => [
		'config'   => [
			'cdn' => [ 'images.cdn.example.net' ],
			'url' => 'https://images.cdn.example.net/wp-content/uploads/hero.jpg',
		],
		'expected' => true,
	],
	'testShouldNotCollectPageHostsForSiteHost'                 => [
		'config'   => [
			'html'           => $page,
			'stylesheets'    => $stylesheets,
			'url'            => 'https://example.org/wp-content/uploads/hero.jpg',
			'should_collect' => false,
		],
		'expected' => true,
	],
	'testShouldAllowDataBackgroundAttributeHost'               => [
		'config'   => [
			'html' => '<html><body><div data-background="https://h-a.example/x.jpg"></div></body></html>',
			'url'  => 'https://h-a.example',
		],
		'expected' => true,
	],
	'testShouldAllowDataOriginalAttributeHost'                 => [
		'config'   => [
			'html' => '<html><body><img data-original="https://h-b.example/x.jpg"></body></html>',
			'url'  => 'https://h-b.example',
		],
		'expected' => true,
	],
	'testShouldAllowDataImageAttributeHost'                    => [
		'config'   => [
			'html' => '<html><body><div data-image="https://h-c.example/x.jpg"></div></body></html>',
			'url'  => 'https://h-c.example',
		],
		'expected' => true,
	],
	'testShouldAllowLazyBackgroundImageAttributeHost'          => [
		'config'   => [
			'html' => '<html><body><div data-lazy-background-image="https://lazy-bg.example/x.jpg"></div></body></html>',
			'url'  => 'https://lazy-bg.example',
		],
		'expected' => true,
	],
	'testShouldRejectHostOnlyInDataImageDescription'           => [
		'config'   => [
			'html' => '<html><body><img src="/a.jpg" data-image-description="&lt;p&gt;See https://attacker.example/promo&lt;/p&gt;" data-image-title="https://attacker2.example"></body></html>',
			'url'  => 'https://attacker.example',
		],
		'expected' => false,
	],
	'testShouldRejectHostOnlyInDataImageTitle'                 => [
		'config'   => [
			'html' => '<html><body><img src="/a.jpg" data-image-title="https://attacker2.example"></body></html>',
			'url'  => 'https://attacker2.example',
		],
		'expected' => false,
	],
	'testShouldRejectHostOnlyInDataOriginalTitle'              => [
		'config'   => [
			'html' => '<html><body><span data-toggle="tooltip" data-original-title="Visit https://tooltip.example">?</span></body></html>',
			'url'  => 'https://tooltip.example',
		],
		'expected' => false,
	],
	'testShouldRejectHostOnlyInJsonDataAttribute'              => [
		'config'   => [
			'html' => '<html><body><div data-settings=\'{"background_image":{"url":"https://h-d.example/x.jpg"}}\'></div></body></html>',
			'url'  => 'https://h-d.example',
		],
		'expected' => false,
	],
	'testShouldAllowHostFromPreloadedLocalStylesheet'          => [
		'config'   => [
			'html'        => '<html><head><link rel="preload" as="style" href="http://example.org/wp-content/uploads/direct.css" onload="this.rel=\'stylesheet\'"></head></html>',
			'stylesheets' => [
				'/var/www/wp-content/uploads/direct.css' => '.hero{background:url(https://h-e.example/bg.png)}',
			],
			'url'         => 'https://h-e.example',
		],
		'expected' => true,
	],
	'testShouldNotReadLocalCssPreloadedAsAnotherType'          => [
		'config'   => [
			'html'        => '<html><head><link rel="preload" as="fetch" href="http://example.org/wp-content/uploads/direct.css"></head></html>',
			'stylesheets' => [
				'/var/www/wp-content/uploads/direct.css' => '.hero{background:url(https://h-e.example/bg.png)}',
			],
			'url'         => 'https://h-e.example',
		],
		'expected' => false,
	],
	'testShouldAllowHostFromImportedLocalStylesheet'           => [
		'config'   => [
			'html'        => '<html><head><link rel="stylesheet" href="http://example.org/wp-content/themes/theme/importer.css"></head></html>',
			'stylesheets' => [
				'/var/www/wp-content/themes/theme/importer.css' => '@import url("deep.css");',
				'/var/www/wp-content/themes/theme/deep.css'     => '.hero{background:url(https://h-f.example/bg.png)}',
			],
			'url'         => 'https://h-f.example',
		],
		'expected' => true,
	],
	'testShouldAllowHostFromParentDirectoryImport'             => [
		'config'   => [
			'html'        => '<html><head><link rel="stylesheet" href="http://example.org/wp-content/themes/child/style.css?ver=2"></head></html>',
			'stylesheets' => [
				'/var/www/wp-content/themes/child/style.css'  => '@import "../parent/style.css?ver=1" screen;',
				'/var/www/wp-content/themes/parent/style.css' => '@font-face{src:url(https://parent-import.example/font.woff2)}',
			],
			'url'         => 'https://parent-import.example/font.woff2',
		],
		'expected' => true,
	],
	'testShouldAllowHostFromImportInRootRelativeStylesheet'    => [
		'config'   => [
			'html'        => '<html><head><link rel="stylesheet" href="/wp-content/themes/theme/importer.css"></head></html>',
			'stylesheets' => [
				'/var/www/wp-content/themes/theme/importer.css' => '@import \'./deep.css\';',
				'/var/www/wp-content/themes/theme/deep.css'     => '.hero{background:url(https://root-relative-import.example/bg.png)}',
			],
			'url'         => 'https://root-relative-import.example',
		],
		'expected' => true,
	],
	'testShouldAllowHostFromRelativeImportOnSiteWithPort'      => [
		'config'   => [
			'site_url'    => 'http://localhost:8888',
			'html'        => '<html><head><link rel="stylesheet" href="http://localhost:8888/wp-content/themes/theme/importer.css"></head></html>',
			'stylesheets' => [
				'/var/www/wp-content/themes/theme/importer.css' => '@import url("deep.css");',
				'/var/www/wp-content/themes/theme/deep.css'     => '.hero{background:url(https://port-import.example/bg.png)}',
			],
			'url'         => 'https://port-import.example',
		],
		'expected' => true,
	],
	'testShouldResolveImportFromSlashlessStylesheetToRoot'     => [
		'config'   => [
			'html'        => '<html><head><link rel="stylesheet" href="style.css"></head></html>',
			'stylesheets' => [
				'/var/www/style.css'  => '@import "import.css";',
				'/var/www/import.css' => '.hero{background:url(https://slashless-import.example/bg.png)}',
			],
			'url'         => 'https://slashless-import.example',
		],
		'expected' => true,
	],
	'testShouldFollowCircularImportsOnce'                      => [
		'config'   => [
			'html'        => '<html><head><link rel="stylesheet" href="http://example.org/wp-content/a.css"></head></html>',
			'stylesheets' => [
				'/var/www/wp-content/a.css' => '@import url(b.css);',
				'/var/www/wp-content/b.css' => '@import url(a.css);.x{background:url(https://circular.example/x.png)}',
			],
			'url'         => 'https://circular.example',
		],
		'expected' => true,
	],
	'testShouldAllowHostFromStyleBlockRootRelativeImport'      => [
		'config'   => [
			'html'        => '<html><head><style>@import url("/wp-content/inline-import.css");</style></head></html>',
			'stylesheets' => [
				'/var/www/wp-content/inline-import.css' => '.x{background:url(https://inline-import.example/x.png)}',
			],
			'url'         => 'https://inline-import.example',
		],
		'expected' => true,
	],
	'testShouldAllowAbsoluteImportUrlHost'                     => [
		'config'   => [
			'html' => '<html><head><style>@import url("https://imported.example/x.css");</style></head></html>',
			'url'  => 'https://imported.example',
		],
		'expected' => true,
	],
	'testShouldNotReadRemoteImportedStylesheet'                => [
		'config'   => [
			'html'        => '<html><head><link rel="stylesheet" href="http://example.org/wp-content/importer.css"></head></html>',
			'stylesheets' => [
				'/var/www/wp-content/importer.css' => '@import url("https://other-css.example/remote.css");',
				'/var/www/remote.css'              => '.x{background:url(https://remote-import.example/x.png)}',
			],
			'url'         => 'https://remote-import.example',
		],
		'expected' => false,
	],
	'testShouldRejectHostInsidePathOfDataAttribute'            => [
		'config'   => [
			'html' => '<html><body><div data-href="/share?u=//mid-path.example/x"></div></body></html>',
			'url'  => 'https://mid-path.example',
		],
		'expected' => false,
	],
	'testShouldRejectHostInsidePathOfCssUrl'                   => [
		'config'   => [
			'html' => '<html><body><div style="background:url(/a//mid-css.example/x.png)"></div></body></html>',
			'url'  => 'https://mid-css.example',
		],
		'expected' => false,
	],
	'testShouldAllowSrcsetCandidateAfterCommaWithoutSpace'     => [
		'config'   => [
			'html' => '<html><body><img srcset="/a.jpg 1x,https://glued.example/b.jpg 2x"></body></html>',
			'url'  => 'https://glued.example',
		],
		'expected' => true,
	],
	'testShouldReadInsideTitlePrefixedCustomElement'           => [
		'config'   => [
			'html' => '<html><body><title-bar><img src="https://custom-title.example/a.jpg"></title-bar></body></html>',
			'url'  => 'https://custom-title.example',
		],
		'expected' => true,
	],
	'testShouldReadInsideScriptPrefixedCustomElement'          => [
		'config'   => [
			'html' => '<html><body><script-x><img src="https://custom-script.example/a.jpg"></script-x></body></html>',
			'url'  => 'https://custom-script.example',
		],
		'expected' => true,
	],
	'testShouldNotEndTitleAtPrefixedClosingTag'                => [
		'config'   => [
			'html' => '<html><head><title>a</title-x><img src="https://in-title.example/a.jpg"></title></head></html>',
			'url'  => 'https://in-title.example',
		],
		'expected' => false,
	],
	'testShouldCapStylesheetLookups'                           => [
		'config'   => [
			'html'        => '<html><head><link rel="stylesheet" href="http://example.org/wp-content/imports.css"></head></html>',
			'stylesheets' => [
				'/var/www/wp-content/imports.css' => implode( '', array_map( function ( $i ) {
					return '@import "missing-' . $i . '.css";';
				}, range( 1, 200 ) ) ),
			],
			'url'         => 'https://capped.example',
			'max_lookups' => 90,
		],
		'expected' => false,
	],
	'testShouldReadAfterTextareaOpenerInsideAttributeValue'    => [
		'config'   => [
			'html' => '<html><body><div data-snippet="<textarea>"></div><p>after</p><img src="https://after-textarea.example/a.jpg" width="10" height="10" alt=""></body></html>',
			'url'  => 'https://after-textarea.example/a.jpg',
		],
		'expected' => true,
	],
	'testShouldReadAfterScriptOpenerInsideAttributeValue'      => [
		'config'   => [
			'html' => '<html><body><div data-x="<script>"></div><img src="https://after-script.example/a.jpg" width="10" height="10" alt=""></body></html>',
			'url'  => 'https://after-script.example/a.jpg',
		],
		'expected' => true,
	],
	'testShouldReadAfterTitleOpenerInsideSingleQuotedValue'    => [
		'config'   => [
			'html' => "<html><body><div data-x='<title>'></div><img src=\"https://after-title.example/a.jpg\" width=\"10\" height=\"10\" alt=\"\"></body></html>",
			'url'  => 'https://after-title.example/a.jpg',
		],
		'expected' => true,
	],
	'testShouldReadAfterCommentOpenerInsideAttributeValue'     => [
		'config'   => [
			'html' => '<html><body><div data-x="<!--"></div><img src="https://after-comment-opener.example/a.jpg" width="10" height="10" alt=""></body></html>',
			'url'  => 'https://after-comment-opener.example/a.jpg',
		],
		'expected' => true,
	],
	'testShouldReadAfterGreaterThanAndScriptOpenerInValue'     => [
		'config'   => [
			'html' => '<html><body><div data-x="a > <script>"></div><img src="https://after-gt.example/a.jpg" width="10" height="10" alt=""></body></html>',
			'url'  => 'https://after-gt.example/a.jpg',
		],
		'expected' => true,
	],
	'testShouldReadAfterApostropheInUnquotedValue'             => [
		'config'   => [
			'html' => '<html><body><p class=it\'s></p><img src="https://after-apostrophe.example/a.jpg" width="10" height="10" alt=""></body></html>',
			'url'  => 'https://after-apostrophe.example/a.jpg',
		],
		'expected' => true,
	],
	'testShouldStillRemoveScriptAfterApostropheInUnquotedValue' => [
		'config'   => [
			'html' => '<html><body><p class=it\'s></p><script>document.write(\'<img src="https://in-script-after-apostrophe.example/a.jpg">\');</script></body></html>',
			'url'  => 'https://in-script-after-apostrophe.example/a.jpg',
		],
		'expected' => false,
	],
	'testShouldStillRemoveTextareaContent'                     => [
		'config'   => [
			'html' => '<html><body><textarea name="a"><img src="https://in-textarea.example/a.jpg"></textarea></body></html>',
			'url'  => 'https://in-textarea.example/a.jpg',
		],
		'expected' => false,
	],
	'testShouldStillRemoveScriptContentWhenAttributeHasGreaterThan' => [
		'config'   => [
			'html' => '<html><body><script data-x="a > b" type="text/template"><img src="https://in-template.example/a.jpg"></script></body></html>',
			'url'  => 'https://in-template.example/a.jpg',
		],
		'expected' => false,
	],
	'testShouldReadAllStylesheetsWithinDefaultLimits'          => [
		'config'   => [
			'html'        => $three_stylesheets,
			'stylesheets' => $small_stylesheets,
			'url'         => 'https://host-c.example/font.woff2',
		],
		'expected' => true,
	],
	'testShouldNotReadStylesheetBeyondDefaultCount'            => [
		'config'   => [
			'html'        => $many_stylesheets_html,
			'stylesheets' => $many_stylesheets,
			'url'         => 'https://host-35.example/font.woff2',
		],
		'expected' => false,
	],
	'testShouldReadMoreStylesheetsWhenCountLimitRaised'        => [
		'config'   => [
			'html'        => $many_stylesheets_html,
			'stylesheets' => $many_stylesheets,
			'limits'      => [ 'stylesheets' => 40 ],
			'url'         => 'https://host-35.example/font.woff2',
		],
		'expected' => true,
	],
	'testShouldReadFewerStylesheetsWhenCountLimitLowered'      => [
		'config'   => [
			'html'        => $three_stylesheets,
			'stylesheets' => $small_stylesheets,
			'limits'      => [ 'stylesheets' => 1 ],
			'url'         => 'https://host-b.example/font.woff2',
		],
		'expected' => false,
	],
	'testShouldStillReadFirstStylesheetWhenCountLimitLowered'  => [
		'config'   => [
			'html'        => $three_stylesheets,
			'stylesheets' => $small_stylesheets,
			'limits'      => [ 'stylesheets' => 1 ],
			'url'         => 'https://host-a.example/font.woff2',
		],
		'expected' => true,
	],
	'testShouldReadNoStylesheetWhenCountLimitIsZero'           => [
		'config'   => [
			'html'        => $three_stylesheets,
			'stylesheets' => $small_stylesheets,
			'limits'      => [ 'stylesheets' => 0 ],
			'url'         => 'https://host-a.example/font.woff2',
		],
		'expected' => false,
	],
	'testShouldReadLargeStylesheetWhenFileSizeLimitRaised'     => [
		'config'   => [
			'html'        => '<html><head><link rel="stylesheet" href="http://example.org/wp-content/a.css"></head></html>',
			'stylesheets' => [
				'/var/www/wp-content/a.css' => $big_css( 'raised-size.example', 2097153 ),
			],
			'limits'      => [ 'file_size' => 3145728 ],
			'url'         => 'https://raised-size.example/font.woff2',
		],
		'expected' => true,
	],
	'testShouldStopReadingWhenTotalSizeLimitLowered'           => [
		'config'   => [
			'html'        => $three_stylesheets,
			'stylesheets' => $small_stylesheets,
			'limits'      => [ 'total_size' => 70 ],
			'url'         => 'https://host-c.example/font.woff2',
		],
		'expected' => false,
	],
	'testShouldStopLookingUpWhenLookupLimitLowered'            => [
		'config'      => [
			'html'        => $three_stylesheets,
			'stylesheets' => $small_stylesheets,
			'limits'      => [ 'lookups' => 2 ],
			'url'         => 'https://host-c.example/font.woff2',
			'max_lookups' => 2,
		],
		'expected'    => false,
	],
	'testShouldUseDefaultLimitsForInvalidValues'               => [
		'config'   => [
			'html'        => $three_stylesheets,
			'stylesheets' => $small_stylesheets,
			'limits'      => [
				'stylesheets' => -1,
				'lookups'     => 'many',
				'file_size'   => null,
			],
			'url'         => 'https://host-c.example/font.woff2',
		],
		'expected' => true,
	],
	'testShouldAllowPunycodeUrlForUnicodeSiteHost'             => [
		'config'   => [
			'requires_intl' => true,
			'site_url'      => 'http://münchen.example',
			'url'           => 'http://xn--mnchen-3ya.example/a.woff2',
		],
		'expected' => true,
	],
	'testShouldAllowUnicodeUrlForPunycodeSiteHost'             => [
		'config'   => [
			'requires_intl' => true,
			'site_url'      => 'http://xn--mnchen-3ya.example',
			'url'           => 'http://MÜNCHEN.example/a.woff2',
		],
		'expected' => true,
	],
	'testShouldAllowPunycodeUrlForUnicodeHostInPage'           => [
		'config'   => [
			'requires_intl' => true,
			'html'          => '<html><body><img src="https://bücher.example/a.jpg"></body></html>',
			'url'           => 'https://xn--bcher-kva.example/a.jpg',
		],
		'expected' => true,
	],
	'testShouldAllowUnicodeUrlForPunycodeHostInPage'           => [
		'config'   => [
			'requires_intl' => true,
			'html'          => '<html><body><img src="https://xn--bcher-kva.example/a.jpg"></body></html>',
			'url'           => 'https://bücher.example/a.jpg',
		],
		'expected' => true,
	],
	'testShouldAllowPunycodeUrlForUnicodeHostAddedByFilter'    => [
		'config'   => [
			'requires_intl' => true,
			'filter'        => [ 'bücher.example' ],
			'url'           => 'https://xn--bcher-kva.example/a.woff2',
		],
		'expected' => true,
	],
	'testShouldRejectUnicodeHostThePageDoesNotUse'             => [
		'config'   => [
			'requires_intl' => true,
			'html'          => '<html><body><img src="https://bücher.example/a.jpg"></body></html>',
			'url'           => 'https://münchen.example/a.jpg',
		],
		'expected' => false,
	],
	'testShouldRejectPunycodeLookalikeOfAllowedHost'           => [
		'config'   => [
			'requires_intl' => true,
			'html'          => '<html><body><img src="https://bücher.example/a.jpg"></body></html>',
			'url'           => 'https://xn--bcher-kvb.example/a.jpg',
		],
		'expected' => false,
	],
	'testShouldRejectSharpSLookalikeOfAllowedHost'             => [
		'config'   => [
			'requires_intl' => true,
			'html'          => '<html><body><img src="https://assets.example/a.jpg"></body></html>',
			'url'           => 'https://aßets.example/a.woff2',
		],
		'expected' => false,
	],
	'testShouldAllowSharpSHostThePageUses'                     => [
		'config'   => [
			'requires_intl' => true,
			'html'          => '<html><body><img src="https://aßets.example/a.jpg"></body></html>',
			'url'           => 'https://xn--aets-vna.example/a.woff2',
		],
		'expected' => true,
	],
	'testShouldReadSrcAfterGreaterThanInQuotedAttributeValue'  => [
		'config'   => [
			'html' => '<html><body><img alt="a > b" src="https://gt-after-alt.example/a.jpg" width="10" height="10"></body></html>',
			'url'  => 'https://gt-after-alt.example/a.jpg',
		],
		'expected' => true,
	],
	'testShouldRejectMarkupInsideQuotedAttributeValue'         => [
		'config'   => [
			'html' => '<html><body><div title="x><img src=https://hidden-in-title.example/a.jpg>">text</div></body></html>',
			'url'  => 'https://hidden-in-title.example/a.jpg',
		],
		'expected' => false,
	],
	'testShouldRejectSrcInsideValueEndedByNextQuote'           => [
		'config'   => [
			// The value of alt runs to the next quote, like in a browser: there is no src attribute.
			'html' => '<html><body><img alt="a src="https://unclosed-quote.example/a.jpg"></body></html>',
			'url'  => 'https://unclosed-quote.example/a.jpg',
		],
		'expected' => false,
	],
	'testShouldNotFatalOnNumericAttributeNameAndKeepLaterTags' => [
		'config'   => [
			'html' => '<html><body><div 1="x"></div><img src="https://images.example/a.jpg"></body></html>',
			'url'  => 'https://images.example/a.jpg',
		],
		'expected' => true,
	],
	'testShouldCollectSrcOnTagWithNumericAttributeName'        => [
		'config'   => [
			'html' => '<html><body><img 0="x" src="https://numeric-same-tag.example/a.jpg"></body></html>',
			'url'  => 'https://numeric-same-tag.example/a.jpg',
		],
		'expected' => true,
	],
	'testShouldRejectUnrelatedUrlWithNumericAttributeName'     => [
		'config'   => [
			'html' => '<html><body><div 1="x"></div></body></html>',
			'url'  => 'https://not-on-page.example/x',
		],
		'expected' => false,
	],
	'testShouldNotFatalOnMalformedGtmNoscriptIframe'           => [
		'config'   => [
			// The broken closing quote of src leaves 0" to be parsed as an attribute named 0.
			'html' => '<html><body><noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-XXXX&quot; height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript><img src="https://after-gtm.example/a.jpg"></body></html>',
			'url'  => 'https://after-gtm.example/a.jpg',
		],
		'expected' => true,
	],
	'testShouldCollectHrefOnStylesheetLinkWithNumericAttributeName' => [
		'config'   => [
			'html' => '<html><head><link 0="x" rel="stylesheet" href="https://numeric-link.example/s.css"></head></html>',
			'url'  => 'https://numeric-link.example/s.css',
		],
		'expected' => true,
	],
];
