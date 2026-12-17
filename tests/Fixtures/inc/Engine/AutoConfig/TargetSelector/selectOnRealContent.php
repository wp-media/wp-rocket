<?php

$post = function ( $key, $date, $extra = [] ) {
	return array_merge(
		[
			'key'      => $key,
			'type'     => 'post',
			'date'     => $date,
			'status'   => 'publish',
			'password' => '',
			'terms'    => [ 'news' ],
		],
		$extra
	);
};

$page = function ( $key, $date, $extra = [] ) use ( $post ) {
	return $post( $key, $date, array_merge( [ 'type' => 'page', 'terms' => [] ], $extra ) );
};

// Public content, and content that must lose against it whatever its date: a newer draft and a newer password protected post.
$posts = [
	$post( 'first-post', '2024-01-01 10:00:00' ),
	$post( 'latest-post', '2024-03-01 10:00:00' ),
	$post( 'newer-draft', '2024-05-01 10:00:00', [ 'status' => 'draft' ] ),
	$post( 'newer-secret', '2024-06-01 10:00:00', [ 'password' => 'secret' ] ),
	$page( 'about', '2024-01-01 10:00:00' ),
	$page( 'contact', '2024-02-01 10:00:00' ),
	$page( 'newer-draft-page', '2024-07-01 10:00:00', [ 'status' => 'draft' ] ),
];

// The menu holds a duplicate, an unpublished page, a link to another site and a link to the homepage.
$menu = [
	[ 'page' => 'newer-draft-page' ],
	[ 'custom' => 'https://elsewhere.example.net/page/' ],
	[ 'custom' => '{home}' ],
	[ 'page' => 'about' ],
	[ 'page' => 'about' ],
	[ 'page' => 'contact' ],
];

$content = [
	'permalinks' => '/%postname%/',
	'categories' => [ 'news' ],
	'posts'      => $posts,
	'menu'       => [],
];

return [
	'testShouldChooseTheLatestPublicContent'        => [
		'config'   => $content,
		'expected' => [
			[ 'home', 'home' ],
			[ 'post', 'post:latest-post' ],
			[ 'page', 'page:contact' ],
			[ 'archive', 'cat:news' ],
		],
	],
	'testShouldChooseTheFirstMenuPageAfterHome'      => [
		'config'   => array_merge( $content, [ 'menu' => $menu ] ),
		'expected' => [
			[ 'home', 'home' ],
			[ 'menu_1', 'page:about' ],
			[ 'post', 'post:latest-post' ],
			[ 'page', 'page:contact' ],
			[ 'archive', 'cat:news' ],
		],
	],
	'testShouldKeepThePlainPermalinks'               => [
		'config'   => array_merge( $content, [ 'permalinks' => '' ] ),
		'expected' => [
			[ 'home', 'home' ],
			[ 'post', 'post:latest-post' ],
			[ 'page', 'page:contact' ],
			[ 'archive', 'cat:news' ],
		],
	],
	'testFilterShouldRemoveAPage'                    => [
		'config'   => array_merge( $content, [ 'filter' => 'drop_archive' ] ),
		'expected' => [
			[ 'home', 'home' ],
			[ 'post', 'post:latest-post' ],
			[ 'page', 'page:contact' ],
		],
	],
	'testFilterShouldAddAPage'                       => [
		'config'   => array_merge( $content, [ 'filter' => 'add_special' ] ),
		'expected' => [
			[ 'home', 'home' ],
			[ 'post', 'post:latest-post' ],
			[ 'page', 'page:contact' ],
			[ 'archive', 'cat:news' ],
			[ 'special', 'url:/special/' ],
		],
	],
];
