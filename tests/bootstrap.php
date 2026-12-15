<?php

// The unit suite runs the add-on's own classes without the panel: composer's dev autoloader gives
// them PHPUnit and Guzzle, and the built add-on's autoloader the scoped SDK.

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';
require glob(dirname(__DIR__) . '/dist/*/vendor/autoload.php')[0];
