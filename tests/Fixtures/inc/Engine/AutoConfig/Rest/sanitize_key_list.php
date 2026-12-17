<?php

return [
	'keys are cleaned'                 => [ 'config' => [ 'value' => [ 'Lazyload', 'minify js!' ] ], 'expected' => [ 'lazyload', 'minifyjs' ] ],
	'duplicates and empty ones go'     => [ 'config' => [ 'value' => [ 'lazyload', 'lazyload', '!!' ] ], 'expected' => [ 'lazyload' ] ],
	'a non-list is an empty list'      => [ 'config' => [ 'value' => 'lazyload' ], 'expected' => [] ],
];
