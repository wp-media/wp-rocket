<?php

$key_like = 'abcdefghij1234567890abcdefghij12'; // 32 characters, letters and digits.

return [
	'testAPluginNameWithPunctuationShouldKeepItsWords' => [
		'config'   => [ 'text' => 'Foo: Bar & Baz, Inc – Pro' ],
		'expected' => [ 'text' => 'Foo Bar Baz Inc - Pro' ],
	],
	'testDashesOfAnyKindShouldBecomeAHyphen' => [
		'config'   => [ 'text' => "a\u{2010}b\u{2011}c\u{2012}d\u{2013}e\u{2014}f\u{2212}g" ],
		'expected' => [ 'text' => 'a-b-c-d-e-f-g' ],
	],
	'testTheCharactersAllowedByTheServiceShouldBeKept' => [
		'config'   => [ 'text' => 'My_Plugin v1.2+beta/2 (Pro)-x' ],
		'expected' => [ 'text' => 'My_Plugin v1.2+beta/2 (Pro)-x' ],
	],
	'testAnEmojiShouldBecomeASpace' => [
		'config'   => [ 'text' => "Smile \u{1F600} Plugin" ],
		'expected' => [ 'text' => 'Smile Plugin' ],
	],
	'testAccentsAndOtherLettersShouldBeKept' => [
		'config'   => [ 'text' => 'Café Привет 日本語' ],
		'expected' => [ 'text' => 'Café Привет 日本語' ],
	],
	'testADecomposedAccentShouldBeComposed' => [
		'config'   => [ 'text' => "Cafe\u{0301}" ],
		'expected' => [ 'text' => "Caf\u{00E9}" ],
	],
	'testCompatibilityCharactersShouldBeNormalized' => [
		'config'   => [ 'text' => "\u{FB01}le \u{FF21}\u{FF22} 2\u{00B2}" ],
		'expected' => [ 'text' => 'file AB 22' ],
	],
	'testNewlinesAndTabsShouldBeSpacesAndOtherControlsShouldBeRemoved' => [
		'config'   => [ 'text' => "Foo\nBar\tBaz\u{200B}Qux\u{202E}x\u{0007}" ],
		'expected' => [ 'text' => 'Foo Bar BazQuxx' ],
	],
	'testSpacesShouldBeCollapsedAndTrimmed' => [
		'config'   => [ 'text' => "  Foo \u{00A0}  Bar   " ],
		'expected' => [ 'text' => 'Foo Bar' ],
	],
	'testAnAddressWithAnAtSignShouldBeRefused' => [
		'config'   => [ 'text' => 'user@host' ],
		'expected' => [ 'text' => '' ],
	],
	'testAFullWidthAtSignShouldBeRefusedOnceNormalized' => [
		'config'   => [ 'text' => "user\u{FF20}host" ],
		'expected' => [ 'text' => '' ],
	],
	'testAnAddressWithASchemeShouldBeRefused' => [
		'config'   => [ 'text' => 'see https://example.com/page' ],
		'expected' => [ 'text' => '' ],
	],
	'testAFullWidthSchemeShouldBeRefusedOnceNormalized' => [
		'config'   => [ 'text' => "http\u{FF1A}\u{FF0F}\u{FF0F}example.com" ],
		'expected' => [ 'text' => '' ],
	],
	'testAnAddressThatReplacingWouldHideShouldBeRefused' => [
		'config'   => [ 'text' => 'owner@example.com' ],
		'expected' => [ 'text' => '' ],
	],
	'testAKeyLookingTokenShouldBeRefused' => [
		'config'   => [ 'text' => $key_like ],
		'expected' => [ 'text' => '' ],
	],
	'testAKeyLookingTokenWithKeyCharactersShouldBeRefused' => [
		'config'   => [ 'text' => 'sk_live_AbC123-xyz+456/789_QRStuv' ],
		'expected' => [ 'text' => '' ],
	],
	'testATokenOfLettersOnlyShouldBeKeptLikeTheServiceDoes' => [
		'config'   => [ 'text' => str_repeat( 'a', 40 ) ],
		'expected' => [ 'text' => str_repeat( 'a', 40 ) ],
	],
	'testAShortTokenWithDigitsShouldBeKept' => [
		'config'   => [ 'text' => 'abc123def456' ],
		'expected' => [ 'text' => 'abc123def456' ],
	],
	'testAKeyLookingTokenThatTheTrimmingLeavesAloneShouldBeRefused' => [
		'config'   => [ 'text' => ' ' . $key_like . ' ' ],
		'expected' => [ 'text' => '' ],
	],
	'testAKeyLookingTokenMadeOfAWordFollowedByForbiddenCharactersShouldBeRefused' => [
		'config'   => [ 'text' => $key_like . '!!!' ],
		'expected' => [ 'text' => '' ],
	],
	'testAKeyLookingTokenAfterTheCutShouldBeRefused' => [
		// 100 characters of key-like token, then a forbidden tail: the cut keeps the token and nothing else.
		'config'   => [ 'text' => str_repeat( 'ab1', 33 ) . 'x' . ' tail more words here' ],
		'expected' => [ 'text' => '' ],
	],
	'testALongTextShouldBeCutAndNotEndWithASpace' => [
		'config'   => [ 'text' => str_repeat( 'abcd ', 40 ) ],
		'expected' => [
			'text'          => rtrim( str_repeat( 'abcd ', 20 ) ),
			'max_js_length' => 100,
		],
	],
	'testALongWordShouldBeCutToHundredCharacters' => [
		'config'   => [ 'text' => str_repeat( 'x', 300 ) ],
		'expected' => [
			'text'          => str_repeat( 'x', 100 ),
			'max_js_length' => 100,
		],
	],
	'testLettersOutsideTheBasicPlaneShouldBeCountedAsTheServiceCountsThem' => [
		// Each of these letters is 2 characters long for the service, so only 50 fit.
		'config'   => [ 'text' => str_repeat( "\u{20000}", 200 ) ],
		'expected' => [
			'text'          => str_repeat( "\u{20000}", 50 ),
			'max_js_length' => 100,
		],
	],
	'testATextOfForbiddenCharactersOnlyShouldBeEmpty' => [
		'config'   => [ 'text' => '!!! ??? ###' ],
		'expected' => [ 'text' => '' ],
	],
	'testAnEmptyTextShouldStayEmpty' => [
		'config'   => [ 'text' => '' ],
		'expected' => [ 'text' => '' ],
	],
	'testATextThatIsNotValidUtf8ShouldBeEmpty' => [
		'config'   => [ 'text' => "Foo \xFF\xFE Bar" ],
		'expected' => [ 'text' => '' ],
	],
	'testHtmlShouldLoseItsBracketsAndKeepItsWords' => [
		'config'   => [ 'text' => '<b>Bold</b> Plugin' ],
		'expected' => [ 'text' => 'b Bold /b Plugin' ],
	],
];
