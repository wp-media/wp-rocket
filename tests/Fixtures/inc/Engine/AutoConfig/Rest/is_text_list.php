<?php

return [
	'a list of texts'        => [ 'config' => [ 'value' => [ 'lazyload', 'minify_js' ] ], 'expected' => true ],
	'an empty list'          => [ 'config' => [ 'value' => [] ], 'expected' => true ],
	'a list with a number'   => [ 'config' => [ 'value' => [ 'lazyload', 1 ] ], 'expected' => false ],
	'a nested list'          => [ 'config' => [ 'value' => [ [ 'lazyload' ] ] ], 'expected' => false ],
	'a text'                 => [ 'config' => [ 'value' => 'lazyload' ], 'expected' => false ],
];
