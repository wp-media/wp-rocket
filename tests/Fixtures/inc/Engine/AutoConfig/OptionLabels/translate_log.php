<?php

$p  = '2026-01-02 03:04:05 UTC  INFO   ';
$pd = '2026-01-02 03:04:05 UTC  DEBUG  ';

return [
	'testSettingsToTestShouldNameEachKnownOptionAndKeepUnknownOnes' => [
		'config'   => [ 'text' => $p . 'Settings to test (3): minify_css, lazyload_iframes, not_in_the_map' ],
		'expected' => $p . 'Settings to test (3): Minify CSS files, Enable for iframes and videos, not_in_the_map',
	],
	'testSafeToUseShouldNameTheOption' => [
		'config'   => [ 'text' => $p . 'lazyload_iframes · safe to use' ],
		'expected' => $p . 'Enable for iframes and videos · safe to use',
	],
	'testSafeToUseWithItsNoteShouldNameTheOptionAndKeepTheNote' => [
		'config'   => [ 'text' => $p . 'minify_js · safe to use (no check covered the part of the page it can break)' ],
		'expected' => $p . 'Minify JavaScript files · safe to use (no check covered the part of the page it can break)',
	],
	'testNotSafeToUseShouldNameTheOption' => [
		'config'   => [ 'text' => $p . 'minify_css · not safe to use' ],
		'expected' => $p . 'Minify CSS files · not safe to use',
	],
	'testAlreadyOnShouldNameTheOption' => [
		'config'   => [ 'text' => $p . 'preload_links · already on, left as it was' ],
		'expected' => $p . 'Enable link preloading · already on, left as it was',
	],
	'testCouldNotBeVerifiedShouldNameTheOption' => [
		'config'   => [ 'text' => $p . 'delay_js · could not be verified' ],
		'expected' => $p . 'Delay JavaScript execution · could not be verified',
	],
	'testIssueFoundShouldNameEveryOptionOfTheList' => [
		'config'   => [ 'text' => $p . 'minify_css, minify_js, unknown_one · issue found on 2 pages, testing in halves' ],
		'expected' => $p . 'Minify CSS files, Minify JavaScript files, unknown_one · issue found on 2 pages, testing in halves',
	],
	'testIssueFoundOnOnePageAndWithoutPagesShouldBeNamedToo' => [
		'config'   => [
			'text' => $p . "lazyload · issue found on 1 page, testing in halves\n" . $p . 'lazyload, minify_css · issue found, testing in halves',
		],
		'expected' => $p . "Enable for images · issue found on 1 page, testing in halves\n" . $p . 'Enable for images, Minify CSS files · issue found, testing in halves',
	],
	'testALineWithoutThePrefixShouldBeNamedToo' => [
		'config'   => [ 'text' => 'lazyload · safe to use' ],
		'expected' => 'Enable for images · safe to use',
	],
	'testADebugLineShouldBeNamedToo' => [
		'config'   => [ 'text' => $pd . 'cdn · not safe to use' ],
		'expected' => $pd . 'Enable Content Delivery Network · not safe to use',
	],
	'testThePluginsLineShouldStayAsIsEvenWhenAPluginIsNamedLikeAnOptionId' => [
		'config'   => [ 'text' => $p . 'Active plugins (3): lazyload 1.0, minify_css 2.1, Foo Bar (Pro) 3' ],
		'expected' => $p . 'Active plugins (3): lazyload 1.0, minify_css 2.1, Foo Bar (Pro) 3',
	],
	'testAPluginNamedLikeAnOptionIdAndTheWordsOfASettingLineShouldStayAsIs' => [
		'config'   => [ 'text' => $p . 'Active plugins (1): lazyload · safe to use' ],
		'expected' => $p . 'Active plugins (1): lazyload · safe to use',
	],
	'testThePagesAndSiteAndVersionLinesShouldStayAsIs' => [
		'config'   => [
			'text' => $p . "Site: https://site.example.com/lazyload\n"
				. $p . "Pages to test (2):\n"
				. $p . "· home · https://site.example.com/minify_css\n"
				. $p . "· page_1 · https://site.example.com/a · 1280×800\n"
				. $p . "Versions: WordPress 6.8 · PHP 8.3 · WP Rocket 3.20 · Theme minify_css 1\n"
				. $p . "Started by: user #1 (administrator)\n"
				. $p . "Hosting: lazyload\n"
				. $p . "Analyzed home · https://site.example.com/ · 25 s\n"
				. $pd . "↳ home: visual difference 3.2%\n"
				. $p . "STEP 2 done · 1 min 47 s · 3 safe to use, 1 issue found\n",
		],
		'expected' => $p . "Site: https://site.example.com/lazyload\n"
			. $p . "Pages to test (2):\n"
			. $p . "· home · https://site.example.com/minify_css\n"
			. $p . "· page_1 · https://site.example.com/a · 1280×800\n"
			. $p . "Versions: WordPress 6.8 · PHP 8.3 · WP Rocket 3.20 · Theme minify_css 1\n"
			. $p . "Started by: user #1 (administrator)\n"
			. $p . "Hosting: lazyload\n"
			. $p . "Analyzed home · https://site.example.com/ · 25 s\n"
			. $pd . "↳ home: visual difference 3.2%\n"
			. $p . "STEP 2 done · 1 min 47 s · 3 safe to use, 1 issue found\n",
	],
	'testAnIdInsideAWordOrAnUppercaseTokenShouldNotBeReplaced' => [
		'config'   => [ 'text' => $p . 'Settings to test (2): my_lazyload, LAZYLOAD' ],
		'expected' => $p . 'Settings to test (2): my_lazyload, LAZYLOAD',
	],
	'testTheOtherSettingLinesOfThePageResultShouldStayAsIs' => [
		'config'   => [ 'text' => $p . 'home · could not be analyzed (page changes too much to be checked)' ],
		'expected' => $p . 'home · could not be analyzed (page changes too much to be checked)',
	],
	'testAnOptionIdAfterTheWordsOfAnotherShapeShouldStayAsIs' => [
		'config'   => [ 'text' => $p . 'Restored: lazyload · safe to use' ],
		'expected' => $p . 'Restored: lazyload · safe to use',
	],
	'testTheLastLineWithoutANewlineAndAnEmptyLastLineShouldBeKept' => [
		'config'   => [ 'text' => $p . "lazyload · safe to use\n\n" . $p . 'cdn · not safe to use' ],
		'expected' => $p . "Enable for images · safe to use\n\n" . $p . 'Enable Content Delivery Network · not safe to use',
	],
];
