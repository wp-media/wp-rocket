<?php

$theme = [
	'template'   => 'parent-theme',
	'stylesheet' => 'child-theme',
];

$plugins = [ 'elementor/elementor.php', 'other/other.php' ];

return [
	'testShouldDoNothingWhenImporting'                 => [
		'config'   => [
			'importing'      => true,
			'hook_extra'     => [ 'action' => 'update', 'type' => 'theme', 'themes' => [ 'child-theme' ] ],
			'theme'          => $theme,
			'active_plugins' => $plugins,
			'opt_in'         => [ 'child-theme' ],
			'allowed'        => true,
		],
		'expected' => [ 'consulted' => [], 'truncate' => false ],
	],
	'testShouldDoNothingWhenNotAnUpdate'               => [
		'config'   => [
			'importing'      => false,
			'hook_extra'     => [ 'action' => 'install', 'type' => 'theme', 'themes' => [ 'child-theme' ] ],
			'theme'          => $theme,
			'active_plugins' => $plugins,
			'opt_in'         => [ 'child-theme' ],
			'allowed'        => true,
		],
		'expected' => [ 'consulted' => [], 'truncate' => false ],
	],
	'testShouldDoNothingForOtherTypes'                 => [
		'config'   => [
			'importing'      => false,
			'hook_extra'     => [ 'action' => 'update', 'type' => 'translation', 'translations' => [ 'child-theme' ] ],
			'theme'          => $theme,
			'active_plugins' => $plugins,
			'opt_in'         => [ 'child-theme' ],
			'allowed'        => true,
		],
		'expected' => [ 'consulted' => [], 'truncate' => false ],
	],
	'testShouldDoNothingByDefaultForActiveTheme'       => [
		'config'   => [
			'importing'      => false,
			'hook_extra'     => [ 'action' => 'update', 'type' => 'theme', 'themes' => [ 'child-theme' ] ],
			'theme'          => $theme,
			'active_plugins' => $plugins,
			'opt_in'         => [],
			'allowed'        => true,
		],
		'expected' => [ 'consulted' => [ [ 'theme', 'child-theme' ] ], 'truncate' => false ],
	],
	'testShouldTruncateWhenActiveThemeIsOptedIn'       => [
		'config'   => [
			'importing'      => false,
			'hook_extra'     => [ 'action' => 'update', 'type' => 'theme', 'themes' => [ 'child-theme' ] ],
			'theme'          => $theme,
			'active_plugins' => $plugins,
			'opt_in'         => [ 'child-theme' ],
			'allowed'        => true,
		],
		'expected' => [ 'consulted' => [ [ 'theme', 'child-theme' ] ], 'truncate' => true ],
	],
	'testShouldTruncateWhenParentThemeIsOptedIn'       => [
		'config'   => [
			'importing'      => false,
			'hook_extra'     => [ 'action' => 'update', 'type' => 'theme', 'themes' => [ 'parent-theme' ] ],
			'theme'          => $theme,
			'active_plugins' => $plugins,
			'opt_in'         => [ 'parent-theme' ],
			'allowed'        => true,
		],
		'expected' => [ 'consulted' => [ [ 'theme', 'parent-theme' ] ], 'truncate' => true ],
	],
	'testShouldTruncateForSingleThemeUpdate'           => [
		'config'   => [
			'importing'      => false,
			'hook_extra'     => [ 'action' => 'update', 'type' => 'theme', 'theme' => 'child-theme' ],
			'theme'          => $theme,
			'active_plugins' => $plugins,
			'opt_in'         => [ 'child-theme' ],
			'allowed'        => true,
		],
		'expected' => [ 'consulted' => [ [ 'theme', 'child-theme' ] ], 'truncate' => true ],
	],
	'testShouldIgnoreInactiveTheme'                    => [
		'config'   => [
			'importing'      => false,
			'hook_extra'     => [ 'action' => 'update', 'type' => 'theme', 'themes' => [ 'twentytwenty' ] ],
			'theme'          => $theme,
			'active_plugins' => $plugins,
			'opt_in'         => [ 'twentytwenty' ],
			'allowed'        => true,
		],
		'expected' => [ 'consulted' => [], 'truncate' => false ],
	],
	'testShouldTruncateWhenActivePluginIsOptedIn'      => [
		'config'   => [
			'importing'      => false,
			'hook_extra'     => [ 'action' => 'update', 'type' => 'plugin', 'plugins' => [ 'elementor/elementor.php' ] ],
			'theme'          => $theme,
			'active_plugins' => $plugins,
			'opt_in'         => [ 'elementor/elementor.php' ],
			'allowed'        => true,
		],
		'expected' => [ 'consulted' => [ [ 'plugin', 'elementor/elementor.php' ] ], 'truncate' => true ],
	],
	'testShouldTruncateForSinglePluginUpdate'          => [
		'config'   => [
			'importing'      => false,
			'hook_extra'     => [ 'action' => 'update', 'type' => 'plugin', 'plugin' => 'elementor/elementor.php' ],
			'theme'          => $theme,
			'active_plugins' => $plugins,
			'opt_in'         => [ 'elementor/elementor.php' ],
			'allowed'        => true,
		],
		'expected' => [ 'consulted' => [ [ 'plugin', 'elementor/elementor.php' ] ], 'truncate' => true ],
	],
	'testShouldIgnoreInactivePlugin'                   => [
		'config'   => [
			'importing'      => false,
			'hook_extra'     => [ 'action' => 'update', 'type' => 'plugin', 'plugins' => [ 'hello-dolly/hello.php' ] ],
			'theme'          => $theme,
			'active_plugins' => $plugins,
			'opt_in'         => [ 'hello-dolly/hello.php' ],
			'allowed'        => true,
		],
		'expected' => [ 'consulted' => [], 'truncate' => false ],
	],
	'testShouldOnlyTruncateForOptedInItems'            => [
		'config'   => [
			'importing'      => false,
			'hook_extra'     => [ 'action' => 'update', 'type' => 'plugin', 'plugins' => [ 'elementor/elementor.php', 'other/other.php' ] ],
			'theme'          => $theme,
			'active_plugins' => $plugins,
			'opt_in'         => [ 'other/other.php' ],
			'allowed'        => true,
		],
		'expected' => [
			'consulted' => [ [ 'plugin', 'elementor/elementor.php' ], [ 'plugin', 'other/other.php' ] ],
			'truncate'  => true,
		],
	],
	'testShouldTruncateOnlyOnceWhenSeveralItemsAreOptedIn' => [
		'config'   => [
			'importing'      => false,
			'hook_extra'     => [ 'action' => 'update', 'type' => 'plugin', 'plugins' => [ 'elementor/elementor.php', 'other/other.php' ] ],
			'theme'          => $theme,
			'active_plugins' => $plugins,
			'opt_in'         => [ 'elementor/elementor.php', 'other/other.php' ],
			'allowed'        => true,
		],
		'expected' => [ 'consulted' => [ [ 'plugin', 'elementor/elementor.php' ] ], 'truncate' => true ],
	],
	'testShouldNotTruncateWhenFeatureIsNotAllowed'     => [
		'config'   => [
			'importing'      => false,
			'hook_extra'     => [ 'action' => 'update', 'type' => 'theme', 'themes' => [ 'child-theme' ] ],
			'theme'          => $theme,
			'active_plugins' => $plugins,
			'opt_in'         => [ 'child-theme' ],
			'allowed'        => false,
		],
		'expected' => [ 'consulted' => [ [ 'theme', 'child-theme' ] ], 'truncate' => false ],
	],
];
