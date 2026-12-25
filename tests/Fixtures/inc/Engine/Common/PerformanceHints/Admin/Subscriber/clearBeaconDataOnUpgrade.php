<?php

$atf_rows = [
	[
		'url'      => 'http://example.org',
		'status'   => 'completed',
		'lcp'      => json_encode( (object) [ 'type' => 'img', 'src' => 'http://example.org/wp-content/uploads/image.jpg' ] ),
		'viewport' => json_encode( [] ),
	],
	[
		'url'      => 'http://example.org/page-1/',
		'status'   => 'completed',
		'lcp'      => json_encode( (object) [ 'type' => 'img', 'src' => 'http://example.org/wp-content/uploads/image.jpg' ] ),
		'viewport' => json_encode( [] ),
	],
];

$lrc_rows = [
	[
		'url'            => 'http://example.org/',
		'is_mobile'      => 0,
		'below_the_fold' => json_encode( [ '93548b90aa8f4989f7198144479055dc' ] ),
		'status'         => 'completed',
	],
];

return [
	'shouldEmptyTablesWhenFeaturesAreDisabledWithoutLicence' => [
		'config'   => [
			'features_enabled' => false,
			'atf_rows'         => $atf_rows,
			'lrc_rows'         => $lrc_rows,
		],
		'expected' => [
			'atf_count' => 0,
			'lrc_count' => 0,
		],
	],
	'shouldEmptyTablesWhenFeaturesAreEnabled'                => [
		'config'   => [
			'features_enabled' => true,
			'atf_rows'         => $atf_rows,
			'lrc_rows'         => $lrc_rows,
		],
		'expected' => [
			'atf_count' => 0,
			'lrc_count' => 0,
		],
	],
];
